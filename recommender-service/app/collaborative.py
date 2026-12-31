# -*- coding: utf-8 -*-
from __future__ import annotations

import logging
from typing import Dict, List, Optional, Tuple

import numpy as np
import pandas as pd
from sklearn.metrics.pairwise import cosine_similarity
from sqlalchemy import text

from app.database import engine

logger = logging.getLogger(__name__)


class CollaborativeRecommender:
    def __init__(self, default_k: int = 3, min_common_items: int = 1) -> None:
        self.default_k = default_k
        self.min_common_items = min_common_items

        self.df_wisata: pd.DataFrame = pd.DataFrame()
        self.df_interaksi: pd.DataFrame = pd.DataFrame()
        self.wisata_name_map: Dict[int, str] = {}

        # Matriks dasar & rata-rata tiap user (untuk Mean-Centering / Adjusted Cosine)
        self.user_item_matrix: pd.DataFrame = pd.DataFrame()
        self.user_means: pd.Series = pd.Series(dtype=float)
        self.user_centered_matrix: pd.DataFrame = pd.DataFrame()

        # Matriks untuk Item-Based CF
        self.item_ratings_filled: pd.DataFrame = pd.DataFrame()
        self.item_centered_filled: pd.DataFrame = pd.DataFrame()
        self.item_matrix: pd.DataFrame = pd.DataFrame()
        self.item_similarity_df: pd.DataFrame = pd.DataFrame()

        # Matriks untuk User-Based CF
        self.user_similarity_df: pd.DataFrame = pd.DataFrame()
        self.user_common_counts_df: pd.DataFrame = pd.DataFrame()

    def load_data(
        self,
        df_wisata: pd.DataFrame | None = None,
        df_interaksi: pd.DataFrame | None = None,
    ) -> None:
        """Muat data dari MySQL (atau pakai DataFrame bersama dari main.py) lalu latih kedua matriks CF."""
        if df_wisata is None or df_interaksi is None:
            with engine.connect() as conn:
                if df_wisata is None:
                    df_wisata = pd.read_sql(
                        text("SELECT wisata_id, nama_wisata FROM wisatas"),
                        conn,
                    )
                if df_interaksi is None:
                    df_interaksi = pd.read_sql(
                        text(
                            "SELECT user_id, wisata_id, rating "
                            "FROM interaksis WHERE rating IS NOT NULL AND rating > 0"
                        ),
                        conn,
                    )

        self.df_wisata = df_wisata.copy()
        self.df_interaksi = df_interaksi.copy()

        if self.df_wisata.empty:
            logger.warning("CollaborativeRecommender: tabel wisatas kosong.")
            self._reset_matrices()
            return

        self.df_wisata["wisata_id"] = self.df_wisata["wisata_id"].astype(int)
        all_wisata_ids = self.df_wisata["wisata_id"].unique().tolist()
        self.wisata_name_map = dict(
            zip(self.df_wisata["wisata_id"], self.df_wisata["nama_wisata"].astype(str))
        )

        if self.df_interaksi.empty:
            logger.warning("CollaborativeRecommender: belum ada interaksi ber-rating.")
            self._reset_matrices()
            return

        self.df_interaksi["user_id"] = self.df_interaksi["user_id"].astype(int)
        self.df_interaksi["wisata_id"] = self.df_interaksi["wisata_id"].astype(int)
        self.df_interaksi["rating"] = self.df_interaksi["rating"].astype(float)

        # ---------------------------------------------------------------------
        # 1. BANGUN MATRIKS USER-ITEM & KURANGI DENGAN RATA-RATA TIAP USER
        #    (Dilakukan saat unrated masih NaN agar sel kosong tidak jadi negatif)
        # ---------------------------------------------------------------------
        self.user_item_matrix = self.df_interaksi.pivot_table(
            index="user_id",
            columns="wisata_id",
            values="rating",
            aggfunc="mean",
        ).reindex(columns=all_wisata_ids)
        self.user_item_matrix.index = self.user_item_matrix.index.astype(int)
        self.user_item_matrix.columns = self.user_item_matrix.columns.astype(int)

        self.user_means = self.user_item_matrix.mean(axis=1)
        self.user_centered_matrix = self.user_item_matrix.sub(self.user_means, axis=0)

        # ---------------------------------------------------------------------
        # 2. PERSIAPAN USER-BASED CF (Mean-Centered Cosine / Pearson-like)
        # ---------------------------------------------------------------------
        self.user_similarity_df, self.user_common_counts_df = self._calculate_user_similarity(
            self.user_centered_matrix
        )

        # ---------------------------------------------------------------------
        # 3. PERSIAPAN ITEM-BASED CF (Adjusted Cosine Similarity)
        #    Unrated diisi 0.0 SETELAH mean-centering, lalu Transpose
        # ---------------------------------------------------------------------
        self.item_ratings_filled = self.user_item_matrix.fillna(0.0)
        self.item_centered_filled = self.user_centered_matrix.fillna(0.0)
        self.item_matrix = self.item_centered_filled.T

        item_sim_matrix = cosine_similarity(self.item_matrix.to_numpy(dtype=float))
        self.item_similarity_df = pd.DataFrame(
            item_sim_matrix,
            index=self.item_matrix.index,
            columns=self.item_matrix.index,
        )

        logger.info(
            "CollaborativeRecommender loaded (mean-centered): %d active users, %d items, %d ratings (sparsity=%.1f%%)",
            len(self.user_item_matrix.index),
            len(all_wisata_ids),
            len(self.df_interaksi),
            self.get_sparsity() * 100,
        )

    def _reset_matrices(self) -> None:
        self.user_item_matrix = pd.DataFrame()
        self.user_means = pd.Series(dtype=float)
        self.user_centered_matrix = pd.DataFrame()
        self.item_ratings_filled = pd.DataFrame()
        self.item_centered_filled = pd.DataFrame()
        self.item_matrix = pd.DataFrame()
        self.item_similarity_df = pd.DataFrame()
        self.user_similarity_df = pd.DataFrame()
        self.user_common_counts_df = pd.DataFrame()

    def get_sparsity(self) -> float:
        """Persentase sel kosong pada matriks User-Item (berguna untuk laporan/evaluasi)."""
        if self.user_item_matrix.empty:
            return 1.0
        total_cells = self.user_item_matrix.size
        filled_cells = int(self.user_item_matrix.notna().sum().sum())
        return float(1.0 - (filled_cells / total_cells)) if total_cells > 0 else 1.0

    def get_user_rating_count(self, user_id: int) -> int:
        """Hitung berapa destinasi unik yang sudah dinilai user (untuk bobot adaptif Hybrid)."""
        if self.user_item_matrix.empty or user_id not in self.user_item_matrix.index:
            return 0
        return int(self.user_item_matrix.loc[user_id].notna().sum())

    # =========================================================================
    # METODE 1: ITEM-BASED COLLABORATIVE FILTERING (Adjusted Cosine)
    # =========================================================================
    def _predict_item_based_detail(
        self, user_id: int, target_item: int
    ) -> Tuple[float, int, float]:
        """Hitung prediksi rating, jumlah item pendukung, dan rata-rata similarity positif."""
        if (
            self.item_ratings_filled.empty
            or user_id not in self.item_ratings_filled.index
            or target_item not in self.item_similarity_df.columns
        ):
            return np.nan, 0, 0.0

        user_ratings = self.item_ratings_filled.loc[user_id]
        similarities = self.item_similarity_df[target_item]

        # Ambil hanya wisata yang pernah dirating user (> 0) dan bukan target_item sendiri
        rated_items = user_ratings[
            (user_ratings > 0) & (user_ratings.index != target_item)
        ].index

        if len(rated_items) == 0:
            return np.nan, 0, 0.0

        # Hanya ambil kemiripan POSITIF (rating di bawah rata-rata menghasilkan adjusted cosine <= 0)
        sim_scores = similarities.loc[rated_items]
        sim_scores = sim_scores[sim_scores > 0]

        if sim_scores.empty:
            return np.nan, 0, 0.0

        item_ratings = user_ratings.loc[sim_scores.index]
        sim_arr = sim_scores.to_numpy(dtype=float)
        rating_arr = item_ratings.to_numpy(dtype=float)

        denominator = float(np.abs(sim_arr).sum())
        if denominator == 0.0:
            return np.nan, 0, 0.0

        prediction = float(np.dot(sim_arr, rating_arr) / denominator)
        avg_sim = float(sim_arr.mean())
        return float(np.clip(prediction, 1.0, 5.0)), int(len(sim_scores)), avg_sim

    def predict_rating_item_based(
        self, user_id: int, target_item: int
    ) -> Tuple[float, int]:
        """Prediksi rating user terhadap target_item dari kemiripan Adjusted Cosine."""
        prediction, n_support, _ = self._predict_item_based_detail(user_id, target_item)
        return prediction, n_support

    def score_all_items_item_based(self, user_id: int) -> Dict[int, Dict]:
        """Kembalikan skor Item-Based CF [0..1] untuk seluruh destinasi wisata."""
        if (
            self.item_ratings_filled.empty
            or user_id not in self.item_ratings_filled.index
        ):
            return {}

        results: Dict[int, Dict] = {}
        for w_id in self.item_similarity_df.columns:
            w_id_int = int(w_id)
            predicted, n_support, avg_sim = self._predict_item_based_detail(user_id, w_id_int)
            if np.isnan(predicted) or np.isinf(predicted):
                continue

            results[w_id_int] = {
                "wisata_id": w_id_int,
                "nama_wisata": self.wisata_name_map.get(w_id_int, f"Wisata #{w_id_int}"),
                "similarity_score": round(float(predicted / 5.0), 4),
                "predicted_rating": round(float(predicted), 2),
                "supporting_items": n_support,
                "avg_similarity": round(avg_sim, 4),
                "alasan": (
                    f"Prediksi rating {predicted:.2f}/5.0 dari pola rating "
                    f"{n_support} wisata yang pernah kamu nilai (adj. cosine rata-rata={avg_sim:.2f})"
                ),
            }
        return results

    def recommend_item_based(
        self,
        user_id: int,
        top_n: int = 6,
        exclude_rated: bool = True,
    ) -> List[Dict]:
        """Ambil Top-N rekomendasi destinasi menggunakan Item-Based CF."""
        if self.get_user_rating_count(user_id) == 0:
            return []

        scored = self.score_all_items_item_based(user_id)
        if not scored:
            return []

        rated_ids = set()
        if exclude_rated:
            row = self.item_ratings_filled.loc[user_id]
            rated_ids = set(row[row > 0].index.astype(int).tolist())

        candidates = [item for w_id, item in scored.items() if w_id not in rated_ids]
        # Tie-breaker avg_similarity agar kandidat seri (mis. user baru 1 rating = 5.00) terurut dari paling mirip
        candidates.sort(
            key=lambda x: (x["predicted_rating"], x["supporting_items"], x["avg_similarity"]),
            reverse=True,
        )
        return candidates[:top_n]

    def recommend_similar_items_cf(
        self, wisata_id: int, top_n: int = 6
    ) -> List[Dict]:
        """Item-to-Item CF: cari destinasi dengan pola rating paling mirip (Adjusted Cosine)."""
        if (
            self.item_similarity_df.empty
            or wisata_id not in self.item_similarity_df.index
        ):
            return []

        sim_series = (
            self.item_similarity_df[wisata_id]
            .drop(labels=[wisata_id], errors="ignore")
            .sort_values(ascending=False)
        )
        sim_series = sim_series[sim_series > 0].head(top_n)

        results: List[Dict] = []
        for w_id, score in sim_series.items():
            w_id_int = int(w_id)
            results.append({
                "wisata_id": w_id_int,
                "nama_wisata": self.wisata_name_map.get(w_id_int, f"Wisata #{w_id_int}"),
                "similarity_score": round(float(score), 4),
                "alasan": f"Pola rating pengunjung mirip (adjusted cosine={score:.2f})",
            })
        return results

    # =========================================================================
    # METODE 2: USER-BASED COLLABORATIVE FILTERING (Mean-Centered Cosine)
    # =========================================================================
    def _calculate_user_similarity(
        self, centered_matrix: pd.DataFrame
    ) -> Tuple[pd.DataFrame, pd.DataFrame]:
        """Hitung Cosine Similarity antar-user pada rating yang sudah dikurangi rata-rata tiap user."""
        users = centered_matrix.index.astype(int).tolist()
        n = len(users)

        arr = centered_matrix.to_numpy(dtype=float)
        notna = ~np.isnan(arr)

        sim_arr = np.zeros((n, n), dtype=float)
        common_arr = np.zeros((n, n), dtype=int)

        for i in range(n):
            row_valid = arr[i, notna[i]]
            sim_arr[i, i] = 1.0 if row_valid.size > 0 and np.linalg.norm(row_valid) > 0 else 0.0
            common_arr[i, i] = int(notna[i].sum())

            for j in range(i + 1, n):
                common_mask = notna[i] & notna[j]
                cnt = int(common_mask.sum())
                common_arr[i, j] = cnt
                common_arr[j, i] = cnt

                if cnt >= self.min_common_items:
                    r1 = arr[i, common_mask].reshape(1, -1)
                    r2 = arr[j, common_mask].reshape(1, -1)
                    if np.linalg.norm(r1) > 0 and np.linalg.norm(r2) > 0:
                        sim = float(cosine_similarity(r1, r2)[0][0])
                        sim_arr[i, j] = sim
                        sim_arr[j, i] = sim

        sim_df = pd.DataFrame(sim_arr, index=users, columns=users)
        common_df = pd.DataFrame(common_arr, index=users, columns=users)
        return sim_df, common_df

    def predict_rating_user_based(
        self,
        user_id: int,
        target_item: int,
        k: Optional[int] = None,
    ) -> Tuple[float, int, List[int]]:
        """Prediksi rating user terhadap target_item dengan mean-centering top-k neighbor."""
        k_val = k if k is not None else self.default_k
        if (
            self.user_item_matrix.empty
            or user_id not in self.user_item_matrix.index
            or target_item not in self.user_item_matrix.columns
        ):
            return np.nan, 0, []

        similarities = self.user_similarity_df[user_id]

        # Cari user lain yang pernah menilai target_item
        rated_users = self.user_item_matrix[target_item].dropna().index
        rated_users = rated_users[rated_users != user_id]

        if len(rated_users) == 0:
            return np.nan, 0, []

        # Ambil top-k neighbor yang memiliki similarity > 0
        sim_scores = similarities.loc[rated_users]
        sim_scores = sim_scores[sim_scores > 0].sort_values(ascending=False).head(k_val)

        if sim_scores.empty:
            return np.nan, 0, []

        user_mean = float(self.user_means.loc[user_id])
        ratings = self.user_item_matrix.loc[sim_scores.index, target_item]
        neighbor_means = self.user_means.loc[sim_scores.index]
        centered_ratings = ratings - neighbor_means

        denominator = float(sim_scores.abs().sum())
        if denominator == 0.0:
            return np.nan, 0, []

        prediction = user_mean + float((sim_scores * centered_ratings).sum() / denominator)
        neighbor_ids = [int(u) for u in sim_scores.index.tolist()]
        return float(np.clip(prediction, 1.0, 5.0)), len(neighbor_ids), neighbor_ids

    def score_all_items_user_based(
        self, user_id: int, k: Optional[int] = None
    ) -> Dict[int, Dict]:
        """Kembalikan skor User-Based CF [0..1] untuk seluruh destinasi wisata."""
        if (
            self.user_item_matrix.empty
            or user_id not in self.user_item_matrix.index
        ):
            return {}

        results: Dict[int, Dict] = {}
        for w_id in self.user_item_matrix.columns:
            w_id_int = int(w_id)
            predicted, n_neighbors, neighbor_ids = self.predict_rating_user_based(
                user_id, w_id_int, k=k
            )
            if np.isnan(predicted) or np.isinf(predicted):
                continue

            neighbor_text = ", ".join(f"User #{uid}" for uid in neighbor_ids)
            results[w_id_int] = {
                "wisata_id": w_id_int,
                "nama_wisata": self.wisata_name_map.get(w_id_int, f"Wisata #{w_id_int}"),
                "similarity_score": round(float(predicted / 5.0), 4),
                "predicted_rating": round(float(predicted), 2),
                "neighbors_used": n_neighbors,
                "neighbor_ids": neighbor_ids,
                "alasan": (
                    f"Prediksi rating {predicted:.2f}/5.0 dari "
                    f"{n_neighbors} neighbor ({neighbor_text})"
                ),
            }
        return results

    def recommend_user_based(
        self,
        user_id: int,
        top_n: int = 6,
        k: Optional[int] = None,
        exclude_rated: bool = True,
    ) -> List[Dict]:
        """Ambil Top-N rekomendasi destinasi menggunakan User-Based CF."""
        if self.get_user_rating_count(user_id) == 0:
            return []

        scored = self.score_all_items_user_based(user_id, k=k)
        if not scored:
            return []

        rated_ids = set()
        if exclude_rated:
            row = self.user_item_matrix.loc[user_id]
            rated_ids = set(row.dropna().index.astype(int).tolist())

        candidates = [item for w_id, item in scored.items() if w_id not in rated_ids]
        candidates.sort(
            key=lambda x: (x["predicted_rating"], x["neighbors_used"]),
            reverse=True,
        )
        return candidates[:top_n]


collaborative_engine = CollaborativeRecommender(default_k=3, min_common_items=1)


if __name__ == "__main__":
    collaborative_engine.load_data()
    if collaborative_engine.user_item_matrix.empty:
        print("Belum ada data interaksi ber-rating di MySQL.")
    else:
        print(f"Ukuran User-Item Matrix : {collaborative_engine.user_item_matrix.shape}")
        print(f"Ukuran Item-Sim Matrix  : {collaborative_engine.item_similarity_df.shape}")
        print(f"Tingkat Sparsity        : {collaborative_engine.get_sparsity() * 100:.2f}%")

        sample_uid = int(collaborative_engine.user_item_matrix.index[0])
        sample_wid = int(collaborative_engine.item_similarity_df.index[0])

        print(f"\n=== [Item-Based CF] Top-5 Rekomendasi untuk User ID {sample_uid} ===")
        for idx, rec in enumerate(
            collaborative_engine.recommend_item_based(sample_uid, top_n=5), start=1
        ):
            print(
                f"{idx}. [{rec['wisata_id']}] {rec['nama_wisata']} "
                f"| score={rec['similarity_score']} | {rec['alasan']}"
            )

        print(f"\n=== [User-Based CF] Top-5 Rekomendasi untuk User ID {sample_uid} (k=3) ===")
        for idx, rec in enumerate(
            collaborative_engine.recommend_user_based(sample_uid, top_n=5, k=3), start=1
        ):
            print(
                f"{idx}. [{rec['wisata_id']}] {rec['nama_wisata']} "
                f"| score={rec['similarity_score']} | {rec['alasan']}"
            )

        print(f"\n=== [Item-to-Item CF] Wisata Serupa untuk Wisata ID {sample_wid} ===")
        for idx, rec in enumerate(
            collaborative_engine.recommend_similar_items_cf(sample_wid, top_n=5), start=1
        ):
            print(
                f"{idx}. [{rec['wisata_id']}] {rec['nama_wisata']} "
                f"| sim={rec['similarity_score']} | {rec['alasan']}"
            )