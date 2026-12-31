# -*- coding: utf-8 -*-
from __future__ import annotations

import logging
from typing import Dict, List, Optional, Tuple

from app.collaborative import collaborative_engine
from app.demographic import demographic_engine
from app.recommender import recommender_engine

logger = logging.getLogger(__name__)

# Profil bobot adaptif berdasarkan jumlah rating pengguna (total masing-masing = 1.00)
WEIGHT_PROFILES: Dict[str, Dict[str, float]] = {
    "cold_start": {
        "cbf": 0.00,
        "demographic": 1.00,
        "item_cf": 0.00,
        "user_cf": 0.00,
    },
    "warming_up": {
        "cbf": 0.30,
        "demographic": 0.30,
        "item_cf": 0.25,
        "user_cf": 0.15,
    },
    "active": {
        "cbf": 0.25,
        "demographic": 0.15,
        "item_cf": 0.35,
        "user_cf": 0.25,
    },
}

METHOD_LABELS: Dict[str, str] = {
    "cbf": "Content-Based",
    "demographic": "Demographic",
    "item_cf": "Item-Based CF",
    "user_cf": "User-Based CF",
}


class HybridRecommender:
    def _resolve_weights(
        self,
        rating_count: int,
        custom_weights: Optional[Dict[str, float]] = None,
    ) -> Tuple[str, Dict[str, float]]:
        """Tentukan mode pengguna dan bobot yang digunakan (bisa override manual untuk eksperimen)."""
        if rating_count == 0:
            profile_mode = "cold_start"
        elif rating_count <= 2:
            profile_mode = "warming_up"
        else:
            profile_mode = "active"

        if custom_weights is not None:
            total = sum(max(0.0, float(v)) for v in custom_weights.values())
            if total <= 0.0:
                raise ValueError("Total bobot custom harus lebih besar dari 0.")
            normalized = {k: round(max(0.0, float(v)) / total, 4) for k, v in custom_weights.items()}
            return f"{profile_mode}_custom", normalized

        return profile_mode, dict(WEIGHT_PROFILES[profile_mode])

    def _get_cbf_scores(self, user_id: int) -> Dict[int, Dict]:
        """Ambil seluruh skor CBF [0..1] dari recommender_engine tanpa mengubah recommender.py."""
        total_items = len(recommender_engine.df_wisata)
        if total_items == 0:
            return {}

        cbf_list = recommender_engine.recommend_for_user(user_id=user_id, top_n=total_items)
        results: Dict[int, Dict] = {}
        for item in cbf_list:
            w_id = int(item["wisata_id"])
            score = float(item["similarity_score"])
            results[w_id] = {
                "wisata_id": w_id,
                "nama_wisata": str(item["nama_wisata"]),
                "similarity_score": round(score, 4),
                "alasan": f"Mirip dengan wisata yang kamu sukai (TF-IDF={score:.2f})",
            }
        return results

    def _get_rated_ids(self, user_id: int) -> set[int]:
        df_i = collaborative_engine.df_interaksi
        if df_i.empty:
            return set()
        return set(df_i.loc[df_i["user_id"] == user_id, "wisata_id"].astype(int).tolist())

    def recommend_hybrid(
        self,
        user_id: int,
        top_n: int = 6,
        k: int = 3,
        exclude_rated: bool = True,
        custom_weights: Optional[Dict[str, float]] = None,
    ) -> Dict:
        """Gabungkan skor CBF, Demographic, Item-Based CF, dan User-Based CF menjadi 1 peringkat."""
        rating_count = collaborative_engine.get_user_rating_count(user_id)
        profile_mode, weights = self._resolve_weights(rating_count, custom_weights)

        # Kumpulkan skor [0..1] dari keempat mesin
        method_scores: Dict[str, Dict[int, Dict]] = {
            "cbf": self._get_cbf_scores(user_id) if weights.get("cbf", 0.0) > 0 else {},
            "demographic": demographic_engine.score_all_items(user_id) if weights.get("demographic", 0.0) > 0 else {},
            "item_cf": collaborative_engine.score_all_items_item_based(user_id) if weights.get("item_cf", 0.0) > 0 else {},
            "user_cf": collaborative_engine.score_all_items_user_based(user_id, k=k) if weights.get("user_cf", 0.0) > 0 else {},
        }

        # Himpun semua wisata_id kandidat dari mesin yang aktif
        candidate_ids: set[int] = set()
        for scores_dict in method_scores.values():
            candidate_ids.update(scores_dict.keys())

        if not candidate_ids:
            return {
                "profile_mode": profile_mode,
                "rating_count": rating_count,
                "weights_used": weights,
                "recommendations": [],
            }

        rated_ids = self._get_rated_ids(user_id) if exclude_rated else set()
        name_map = demographic_engine.wisata_name_map or collaborative_engine.wisata_name_map

        combined: List[Dict] = []
        for w_id in candidate_ids:
            if w_id in rated_ids:
                continue

            weighted_sum = 0.0
            active_weight_sum = 0.0
            breakdown: Dict[str, Optional[float]] = {
                "cbf": None,
                "demographic": None,
                "item_cf": None,
                "user_cf": None,
            }
            active_methods: List[str] = []
            best_method: Optional[str] = None
            best_contribution = -1.0
            best_reason = ""

            for method_key, scores_dict in method_scores.items():
                w = weights.get(method_key, 0.0)
                if w <= 0.0 or w_id not in scores_dict:
                    continue

                entry = scores_dict[w_id]
                s = float(entry["similarity_score"])
                contribution = w * s

                weighted_sum += contribution
                active_weight_sum += w
                breakdown[method_key] = round(s, 4)
                active_methods.append(method_key)

                if contribution > best_contribution:
                    best_contribution = contribution
                    best_method = method_key
                    best_reason = str(entry.get("alasan", ""))

            if active_weight_sum <= 0.0:
                continue

            final_score = weighted_sum / active_weight_sum
            active_labels = " + ".join(METHOD_LABELS[m] for m in active_methods)
            dominant_label = METHOD_LABELS[best_method] if best_method else "Hybrid"

            combined.append({
                "wisata_id": int(w_id),
                "nama_wisata": name_map.get(int(w_id), f"Wisata #{w_id}"),
                "similarity_score": round(float(final_score), 4),
                "active_methods": active_methods,
                "dominant_method": best_method,
                "score_breakdown": breakdown,
                "alasan": f"[{dominant_label}] {best_reason} ({len(active_methods)} metode: {active_labels})",
            })

        combined.sort(
            key=lambda x: (x["similarity_score"], len(x["active_methods"])),
            reverse=True,
        )

        return {
            "profile_mode": profile_mode,
            "rating_count": rating_count,
            "weights_used": weights,
            "recommendations": combined[:top_n],
        }


hybrid_engine = HybridRecommender()


if __name__ == "__main__":
    from sqlalchemy import text
    import pandas as pd
    from app.database import engine

    recommender_engine.load_data_and_train()
    with engine.connect() as conn:
        df_u = pd.read_sql(text("SELECT * FROM users"), conn)
        df_w = pd.read_sql(text("SELECT * FROM wisatas"), conn)
        df_i = pd.read_sql(
            text("SELECT user_id, wisata_id, rating FROM interaksis WHERE rating IS NOT NULL AND rating > 0"),
            conn,
        )
    demographic_engine.load_data(df_u, df_w, df_i)
    collaborative_engine.load_data(df_w, df_i)

    # Uji 1 user aktif (user pertama di data interaksi) & 1 user cold-start (mis. #16 jika belum rating)
    test_users = []
    if not df_i.empty:
        test_users.append(int(df_i["user_id"].iloc[0]))
    if 16 in df_u["user_id"].astype(int).values and 16 not in test_users:
        test_users.append(16)

    for uid in test_users:
        res = hybrid_engine.recommend_hybrid(user_id=uid, top_n=5, k=3)
        print(
            f"\n=== [Hybrid] User ID {uid} | mode={res['profile_mode']} "
            f"| ratings={res['rating_count']} | weights={res['weights_used']} ==="
        )
        for idx, rec in enumerate(res["recommendations"], start=1):
            print(
                f"{idx}. [{rec['wisata_id']}] {rec['nama_wisata']} "
                f"| hybrid={rec['similarity_score']} | {rec['score_breakdown']}\n"
                f"   -> {rec['alasan']}"
            )