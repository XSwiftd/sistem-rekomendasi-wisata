# -*- coding: utf-8 -*-
from __future__ import annotations

from contextlib import asynccontextmanager
from typing import Dict, List, Optional

import pandas as pd
from fastapi import FastAPI, HTTPException, Query
from pydantic import BaseModel
from sqlalchemy import text

from app.collaborative import collaborative_engine
from app.database import engine
from app.demographic import CRITERIA_COLUMN_MAP, demographic_engine
from app.hybrid import hybrid_engine
from app.recommender import recommender_engine


def reload_all_engines() -> Dict[str, int]:
    """Muat ulang seluruh data dari MySQL dan latih ulang semua 4 mesin rekomendasi."""
    recommender_engine.load_data_and_train()

    with engine.connect() as conn:
        df_users = pd.read_sql(text("SELECT * FROM users"), conn)
        df_wisata = pd.read_sql(text("SELECT * FROM wisatas"), conn)
        df_interaksi = pd.read_sql(
            text(
                "SELECT user_id, wisata_id, rating "
                "FROM interaksis WHERE rating IS NOT NULL AND rating > 0"
            ),
            conn,
        )

    demographic_engine.load_data(df_users=df_users, df_wisata=df_wisata, df_interaksi=df_interaksi)
    collaborative_engine.load_data(df_wisata=df_wisata, df_interaksi=df_interaksi)

    return {
        "total_users": int(len(df_users)),
        "total_items": int(len(df_wisata)),
        "total_ratings": int(len(df_interaksi)),
    }


@asynccontextmanager
async def lifespan(app: FastAPI):
    reload_all_engines()
    yield


app = FastAPI(
    title="NusaTripRec — Hybrid Recommender Engine API",
    description=(
        "Microservice Hybrid Recommendation System: "
        "Content-Based Filtering (TF-IDF + Cosine), Demographic Filtering, "
        "Item-Based CF, User-Based CF, dan Adaptive Weighted Hybrid."
    ),
    version="2.0.0",
    lifespan=lifespan,
)


# =============================================================================
# PYDANTIC RESPONSE SCHEMAS
# =============================================================================
class RecommendationItem(BaseModel):
    wisata_id: int
    nama_wisata: str
    similarity_score: float


class RecommendationResponse(BaseModel):
    status: str
    total: int
    data: List[RecommendationItem]


class DetailedRecommendationItem(BaseModel):
    wisata_id: int
    nama_wisata: str
    similarity_score: float
    alasan: Optional[str] = None
    predicted_rating: Optional[float] = None
    supporting_items: Optional[int] = None
    neighbors_used: Optional[int] = None
    neighbor_ids: Optional[List[int]] = None
    peer_sim_score: Optional[float] = None
    peer_rating: Optional[float] = None
    average_rating: Optional[float] = None
    source_user_id: Optional[int] = None


class DetailedRecommendationResponse(BaseModel):
    status: str
    method: str
    total: int
    data: List[DetailedRecommendationItem]


class HybridRecommendationItem(BaseModel):
    wisata_id: int
    nama_wisata: str
    similarity_score: float
    active_methods: List[str]
    dominant_method: Optional[str] = None
    score_breakdown: Dict[str, Optional[float]]
    alasan: str


class HybridRecommendationResponse(BaseModel):
    status: str
    method: str = "hybrid"
    profile_mode: str
    rating_count: int
    weights_used: Dict[str, float]
    total: int
    data: List[HybridRecommendationItem]


# =============================================================================
# HEALTH & ADMIN ENDPOINTS (Backward Compatible)
# =============================================================================
@app.get("/", tags=["Health"])
def health_check():
    return {
        "status": "online",
        "service": "NusaTripRec Python Hybrid Recommender Engine",
        "version": "2.0.0",
        "total_items_loaded": int(len(recommender_engine.df_wisata)),
        "total_users_loaded": int(len(demographic_engine.df_users)),
        "total_ratings_loaded": int(len(collaborative_engine.df_interaksi)),
        "matrix_sparsity_pct": round(collaborative_engine.get_sparsity() * 100, 2),
        "engines": ["cbf", "demographic", "item_cf", "user_cf", "hybrid"],
    }


@app.post("/recommend/reload", tags=["Admin"])
def reload_model():
    stats = reload_all_engines()
    return {
        "status": "success",
        "message": (
            "Seluruh model (CBF TF-IDF, Demographic, Item-Based CF, "
            "dan User-Based CF) berhasil diperbarui."
        ),
        **stats,
        "matrix_sparsity_pct": round(collaborative_engine.get_sparsity() * 100, 2),
    }


# =============================================================================
# EXISTING ENDPOINTS — CONTENT-BASED FILTERING (Backward Compatible)
# =============================================================================
@app.get("/recommend/user/{user_id}", response_model=RecommendationResponse, tags=["Content-Based"])
def get_user_recommendations(user_id: int, limit: int = Query(6, ge=1, le=20)):
    results = recommender_engine.recommend_for_user(user_id=user_id, top_n=limit)
    return {
        "status": "success",
        "total": len(results),
        "data": results,
    }


@app.get("/recommend/item/{wisata_id}", response_model=RecommendationResponse, tags=["Content-Based"])
def get_item_recommendations(wisata_id: int, limit: int = Query(4, ge=1, le=20)):
    results = recommender_engine.recommend_by_item(wisata_id=wisata_id, top_n=limit)
    return {
        "status": "success",
        "total": len(results),
        "data": results,
    }


# =============================================================================
# NEW ENDPOINT — DEMOGRAPHIC FILTERING
# =============================================================================
@app.get(
    "/recommend/demographic/{user_id}",
    response_model=DetailedRecommendationResponse,
    tags=["Demographic"],
)
def get_demographic_recommendations(
    user_id: int,
    limit: int = Query(6, ge=1, le=20),
    mode: str = Query("weighted", pattern="^(weighted|criteria)$"),
    criteria: str = Query("preferensi_anggaran"),
):
    if mode == "criteria":
        if criteria not in CRITERIA_COLUMN_MAP:
            raise HTTPException(
                status_code=400,
                detail=f"Kriteria '{criteria}' tidak valid. Pilihan: {list(CRITERIA_COLUMN_MAP.keys())}",
            )
        results = demographic_engine.recommend_by_criteria(
            target_user_id=user_id,
            criteria_col=criteria,
            top_n=limit,
        )
        method_label = f"demographic_criteria:{criteria}"
    else:
        results = demographic_engine.recommend_for_user(user_id=user_id, top_n=limit)
        method_label = "demographic_weighted"

    return {
        "status": "success",
        "method": method_label,
        "total": len(results),
        "data": results,
    }


# =============================================================================
# NEW ENDPOINTS — COLLABORATIVE FILTERING (ITEM-BASED & USER-BASED)
# =============================================================================
@app.get(
    "/recommend/cf-item/{user_id}",
    response_model=DetailedRecommendationResponse,
    tags=["Collaborative Filtering"],
)
def get_item_based_cf_recommendations(user_id: int, limit: int = Query(6, ge=1, le=20)):
    results = collaborative_engine.recommend_item_based(user_id=user_id, top_n=limit)
    return {
        "status": "success",
        "method": "item_based_cf",
        "total": len(results),
        "data": results,
    }


@app.get(
    "/recommend/cf-item-similar/{wisata_id}",
    response_model=DetailedRecommendationResponse,
    tags=["Collaborative Filtering"],
)
def get_similar_items_cf(wisata_id: int, limit: int = Query(4, ge=1, le=20)):
    results = collaborative_engine.recommend_similar_items_cf(wisata_id=wisata_id, top_n=limit)
    return {
        "status": "success",
        "method": "item_to_item_cf",
        "total": len(results),
        "data": results,
    }


@app.get(
    "/recommend/cf-user/{user_id}",
    response_model=DetailedRecommendationResponse,
    tags=["Collaborative Filtering"],
)
def get_user_based_cf_recommendations(
    user_id: int,
    limit: int = Query(6, ge=1, le=20),
    k: int = Query(3, ge=1, le=20),
):
    results = collaborative_engine.recommend_user_based(user_id=user_id, top_n=limit, k=k)
    return {
        "status": "success",
        "method": "user_based_cf",
        "total": len(results),
        "data": results,
    }


# =============================================================================
# NEW ENDPOINTS — HYBRID & ALL-IN-ONE COMPARISON
# =============================================================================
@app.get(
    "/recommend/hybrid/{user_id}",
    response_model=HybridRecommendationResponse,
    tags=["Hybrid"],
)
def get_hybrid_recommendations(
    user_id: int,
    limit: int = Query(6, ge=1, le=20),
    k: int = Query(3, ge=1, le=20),
    w_cbf: Optional[float] = Query(None, ge=0.0, le=1.0),
    w_demo: Optional[float] = Query(None, ge=0.0, le=1.0),
    w_item_cf: Optional[float] = Query(None, ge=0.0, le=1.0),
    w_user_cf: Optional[float] = Query(None, ge=0.0, le=1.0),
):
    weight_params = (w_cbf, w_demo, w_item_cf, w_user_cf)
    custom_weights = None
    if any(p is not None for p in weight_params):
        custom_weights = {
            "cbf": w_cbf or 0.0,
            "demographic": w_demo or 0.0,
            "item_cf": w_item_cf or 0.0,
            "user_cf": w_user_cf or 0.0,
        }
        if sum(custom_weights.values()) <= 0.0:
            raise HTTPException(status_code=400, detail="Minimal satu bobot custom harus > 0.")

    result = hybrid_engine.recommend_hybrid(
        user_id=user_id,
        top_n=limit,
        k=k,
        custom_weights=custom_weights,
    )
    recs = result["recommendations"]
    return {
        "status": "success",
        "method": "hybrid",
        "profile_mode": result["profile_mode"],
        "rating_count": result["rating_count"],
        "weights_used": result["weights_used"],
        "total": len(recs),
        "data": recs,
    }


@app.get("/recommend/compare/{user_id}", tags=["Hybrid"])
def compare_all_methods(
    user_id: int,
    limit: int = Query(6, ge=1, le=20),
    k: int = Query(3, ge=1, le=20),
):
    """Ambil hasil dari kelima metode sekaligus dalam 1 request untuk UI tab perbandingan."""
    hybrid_res = hybrid_engine.recommend_hybrid(user_id=user_id, top_n=limit, k=k)
    cbf_res = recommender_engine.recommend_for_user(user_id=user_id, top_n=limit)
    cbf_formatted = [
        {
            **item,
            "alasan": f"Mirip dengan wisata yang kamu sukai (TF-IDF={item['similarity_score']:.2f})",
        }
        for item in cbf_res
    ]
    demo_res = demographic_engine.recommend_for_user(user_id=user_id, top_n=limit)
    cf_item_res = collaborative_engine.recommend_item_based(user_id=user_id, top_n=limit)
    cf_user_res = collaborative_engine.recommend_user_based(user_id=user_id, top_n=limit, k=k)

    return {
        "status": "success",
        "user_id": user_id,
        "profile_mode": hybrid_res["profile_mode"],
        "rating_count": hybrid_res["rating_count"],
        "weights_used": hybrid_res["weights_used"],
        "results": {
            "hybrid": hybrid_res["recommendations"],
            "content_based": cbf_formatted,
            "demographic": demo_res,
            "item_based_cf": cf_item_res,
            "user_based_cf": cf_user_res,
        },
    }