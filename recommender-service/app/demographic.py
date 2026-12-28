from __future__ import annotations

import logging
from typing import Dict, List, Optional

import numpy as np
import pandas as pd
from sqlalchemy import text

from app.database import engine

logger = logging.getLogger(__name__)

# Bobot kemiripan demografis (total = 1.00)
AGE_WEIGHT = 0.10
GENDER_WEIGHT = 0.10
OCCUP_WEIGHT = 0.15
CITY_WEIGHT = 0.15
MINAT_WEIGHT = 0.20       
BUDGET_WEIGHT = 0.15      
DIFFICULTY_WEIGHT = 0.15  

# Pemetaan nama kolom asli -> kolom hasil normalisasi (lowercase & trim)
CRITERIA_COLUMN_MAP = {
    "jenis_kelamin": "_gender",
    "domisili": "_domisili",
    "pekerjaan": "_pekerjaan",
    "minat_kategori": "_minat",
    "preferensi_anggaran": "_anggaran",
    "preferensi_kesulitan": "_kesulitan",
}


def _norm_text(value) -> str:
    if pd.isna(value):
        return ""
    return str(value).strip().lower()


def _norm_gender(value) -> str:
    s = _norm_text(value)
    if s in ("laki-laki", "laki laki", "l", "pria"):
        return "laki-laki"
    if s in ("perempuan", "p", "wanita"):
        return "perempuan"
    return s


# --- Lookup function 
def get_user_by_id(df: pd.DataFrame, target_id: int) -> Optional[Dict]:
    matched_user = df[df["user_id"] == target_id]
    if matched_user.empty:
        return None
    return matched_user.iloc[0].to_dict()


class DemographicRecommender:
    def __init__(self) -> None:
        self.df_users: pd.DataFrame = pd.DataFrame()
        self.df_wisata: pd.DataFrame = pd.DataFrame()
        self.df_interaksi: pd.DataFrame = pd.DataFrame()
        self.wisata_average: pd.DataFrame = pd.DataFrame(columns=["wisata_id", "average_rating"])
        self.wisata_name_map: Dict[int, str] = {}

    def load_data(
        self,
        df_users: pd.DataFrame | None = None,
        df_wisata: pd.DataFrame | None = None,
        df_interaksi: pd.DataFrame | None = None,
    ) -> None:
        """Muat data dari MySQL (pengganti pd.read_csv pada contoh dosen)."""
        if df_users is None or df_wisata is None or df_interaksi is None:
            with engine.connect() as conn:
                if df_users is None:
                    df_users = pd.read_sql(text("SELECT * FROM users"), conn)
                if df_wisata is None:
                    df_wisata = pd.read_sql(text("SELECT * FROM wisatas"), conn)
                if df_interaksi is None:
                    df_interaksi = pd.read_sql(
                        text(
                            "SELECT user_id, wisata_id, rating "
                            "FROM interaksis WHERE rating IS NOT NULL AND rating > 0"
                        ),
                        conn,
                    )

        self.df_users = df_users.copy()
        self.df_wisata = df_wisata.copy()
        self.df_interaksi = df_interaksi.copy()

        # Pastikan tipe data numerik konsisten
        self.df_users["user_id"] = self.df_users["user_id"].astype(int)
        self.df_wisata["wisata_id"] = self.df_wisata["wisata_id"].astype(int)
        if not self.df_interaksi.empty:
            self.df_interaksi["user_id"] = self.df_interaksi["user_id"].astype(int)
            self.df_interaksi["wisata_id"] = self.df_interaksi["wisata_id"].astype(int)
            self.df_interaksi["rating"] = self.df_interaksi["rating"].astype(float)

        # Fallback aman jika kolom 'pekerjaan' belum dimigrasi di environment tertentu
        if "pekerjaan" not in self.df_users.columns:
            self.df_users["pekerjaan"] = ""

        # Normalisasi huruf besar/kecil & spasi agar perbandingan '==' akurat
        self.df_users["_gender"] = self.df_users["jenis_kelamin"].apply(_norm_gender)
        self.df_users["_domisili"] = self.df_users["domisili"].apply(_norm_text)
        self.df_users["_pekerjaan"] = self.df_users["pekerjaan"].apply(_norm_text)
        self.df_users["_minat"] = self.df_users["minat_kategori"].apply(_norm_text)
        self.df_users["_anggaran"] = self.df_users["preferensi_anggaran"].apply(_norm_text)
        self.df_users["_kesulitan"] = self.df_users["preferensi_kesulitan"].apply(_norm_text)
        self.df_users["_usia"] = pd.to_numeric(self.df_users["usia"], errors="coerce")

        # Hitung rata-rata rating tiap wisata (adaptasi movie_average dari kode dosen)
        if not self.df_interaksi.empty:
            self.wisata_average = (
                self.df_interaksi
                .groupby("wisata_id")["rating"]
                .mean()
                .reset_index()
            )
            self.wisata_average.columns = ["wisata_id", "average_rating"]
        else:
            self.wisata_average = pd.DataFrame(columns=["wisata_id", "average_rating"])

        # Kamus wisata_id -> nama_wisata
        self.wisata_name_map = dict(
            zip(self.df_wisata["wisata_id"].astype(int), self.df_wisata["nama_wisata"].astype(str))
        )

        logger.info(
            "DemographicRecommender loaded: %d users, %d wisatas, %d ratings",
            len(self.df_users),
            len(self.df_wisata),
            len(self.df_interaksi),
        )

    # =========================================================================
    # MODE 1 —  Filter Berdasarkan 1 Kriteria
    # =========================================================================
    def recommend_by_criteria(
        self,
        target_user_id: int,
        criteria_col: str = "preferensi_anggaran",
        top_n: int = 6,
        exclude_rated: bool = True,
    ) -> List[Dict]:
        """Rekomendasi dari user lain yang memiliki nilai kriteria demografis persis sama."""
        if self.df_users.empty or self.df_interaksi.empty:
            return []

        if criteria_col not in CRITERIA_COLUMN_MAP:
            raise ValueError(
                f"Kriteria '{criteria_col}' tidak valid. Pilihan: {list(CRITERIA_COLUMN_MAP.keys())}"
            )

        user_profile = get_user_by_id(self.df_users, target_user_id)
        if user_profile is None:
            return []

        norm_col = CRITERIA_COLUMN_MAP[criteria_col]
        target_value = user_profile[norm_col]
        if not target_value:
            return []

        # 1. Ambil user dengan kriteria sama, lalu kecualikan target user
        selected_users = self.df_users[self.df_users[norm_col] == target_value]
        selected_users_exclude_target = selected_users[selected_users["user_id"] != target_user_id]
        selected_ids = selected_users_exclude_target["user_id"]

        # 2. Filter rating dari user-user tersebut
        filtered_ratings = self.df_interaksi[self.df_interaksi["user_id"].isin(selected_ids)]
        if filtered_ratings.empty:
            return []

        # 3. Merge dengan rata-rata rating wisata
        merged_df = pd.merge(filtered_ratings, self.wisata_average, on="wisata_id")

        # 4. Kecualikan destinasi yang sudah pernah dinilai target user
        if exclude_rated:
            rated_ids = set(
                self.df_interaksi.loc[
                    self.df_interaksi["user_id"] == target_user_id, "wisata_id"
                ].tolist()
            )
            merged_df = merged_df[~merged_df["wisata_id"].isin(rated_ids)]

        if merged_df.empty:
            return []

        # 5. Urutkan dari rating tertinggi ke terendah dan hilangkan duplikat wisata
        sorted_wisatas = (
            merged_df
            .sort_values(by=["rating", "average_rating"], ascending=False)
            .drop_duplicates(subset=["wisata_id"], keep="first")
            .head(top_n)
        )

        raw_label = user_profile.get(criteria_col, target_value)
        results: List[Dict] = []
        for _, row in sorted_wisatas.iterrows():
            w_id = int(row["wisata_id"])
            results.append({
                "wisata_id": w_id,
                "nama_wisata": self.wisata_name_map.get(w_id, f"Wisata #{w_id}"),
                "similarity_score": round(float(np.clip(row["rating"] / 5.0, 0.0, 1.0)), 4),
                "peer_rating": round(float(row["rating"]), 2),
                "average_rating": round(float(row["average_rating"]), 2),
                "source_user_id": int(row["user_id"]),
                "alasan": f"Sama {criteria_col.replace('_', ' ')} ({raw_label}) • Rating {row['rating']:.1f}",
            })
        return results

    # =========================================================================
    # MODE 2 — Weighted User Similarity
    # =========================================================================
    def calculate_user_similarity(self, target_user_id: int) -> pd.DataFrame:
        """Hitung skor kemiripan demografis berbobot terhadap seluruh user lain."""
        user_data = get_user_by_id(self.df_users, target_user_id)
        if user_data is None:
            return pd.DataFrame(columns=["user_id", "sim_score", "matched_attrs"])

        user_sim_rows = []

        for _, row in self.df_users.iterrows():
            other_id = int(row["user_id"])
            if other_id == target_user_id:
                continue

            matched_attrs: List[str] = []

            # Rumus usia dosen: (100 - |usia_peer - usia_target|) / 100
            if pd.notna(row["_usia"]) and pd.notna(user_data["_usia"]):
                age_diff = abs(float(row["_usia"]) - float(user_data["_usia"]))
                age_sim = max(0.0, (100.0 - age_diff) / 100.0)
                if age_diff <= 5:
                    matched_attrs.append("usia sebaya")
            else:
                age_sim = 0.0

            # Perbandingan eksak (1 jika sama & tidak kosong, selain itu 0)
            gender_sim = 1.0 if (row["_gender"] and user_data["_gender"] and row["_gender"] == user_data["_gender"]) else 0.0
            if gender_sim == 1.0:
                matched_attrs.append("gender")

            occupation_sim = 1.0 if (row["_pekerjaan"] and user_data["_pekerjaan"] and row["_pekerjaan"] == user_data["_pekerjaan"]) else 0.0
            if occupation_sim == 1.0:
                matched_attrs.append("pekerjaan")

            city_sim = 1.0 if (row["_domisili"] and user_data["_domisili"] and row["_domisili"] == user_data["_domisili"]) else 0.0
            if city_sim == 1.0:
                matched_attrs.append("domisili")

            minat_sim = 1.0 if (row["_minat"] and user_data["_minat"] and row["_minat"] == user_data["_minat"]) else 0.0
            if minat_sim == 1.0:
                matched_attrs.append("minat kategori")

            budget_sim = 1.0 if (row["_anggaran"] and user_data["_anggaran"] and row["_anggaran"] == user_data["_anggaran"]) else 0.0
            if budget_sim == 1.0:
                matched_attrs.append("anggaran")

            difficulty_sim = 1.0 if (row["_kesulitan"] and user_data["_kesulitan"] and row["_kesulitan"] == user_data["_kesulitan"]) else 0.0
            if difficulty_sim == 1.0:
                matched_attrs.append("kesulitan")

            user_sim_score = (
                (age_sim * AGE_WEIGHT)
                + (gender_sim * GENDER_WEIGHT)
                + (occupation_sim * OCCUP_WEIGHT)
                + (city_sim * CITY_WEIGHT)
                + (minat_sim * MINAT_WEIGHT)
                + (budget_sim * BUDGET_WEIGHT)
                + (difficulty_sim * DIFFICULTY_WEIGHT)
            )

            user_sim_rows.append({
                "user_id": other_id,
                "sim_score": float(user_sim_score),
                "matched_attrs": matched_attrs,
            })

        user_sim_df = pd.DataFrame(user_sim_rows, columns=["user_id", "sim_score", "matched_attrs"])
        user_sim_df_sorted = user_sim_df.sort_values(by="sim_score", ascending=False).reset_index(drop=True)
        return user_sim_df_sorted

    def score_all_items(self, user_id: int) -> Dict[int, Dict]:
        """
        Penyelesaian bagian #TASK dari kode dosen:
        Iterasi user_sim_df_sorted -> filter rating peer -> merge wisata_average
        -> urutkan rating tinggi ke rendah -> simpan skor [0..1] untuk tiap wisata.
        """
        if self.df_users.empty or self.df_wisata.empty:
            return {}

        user_sim_df_sorted = self.calculate_user_similarity(user_id)
        if user_sim_df_sorted.empty:
            return {}

        results: Dict[int, Dict] = {}

        if not self.df_interaksi.empty:
            for _, sim_row in user_sim_df_sorted.iterrows():
                peer_id = int(sim_row["user_id"])
                peer_sim = float(sim_row["sim_score"])
                matched_attrs: List[str] = sim_row["matched_attrs"]

                # Filtered ratings berdasarkan user_id peer mirip
                filtered_ratings = self.df_interaksi[self.df_interaksi["user_id"] == peer_id]
                if filtered_ratings.empty:
                    continue

                # Merge dengan rata-rata rating wisata
                merged_df = pd.merge(filtered_ratings, self.wisata_average, on="wisata_id")

                # TASK: Urutkan rekomendasi berdasarkan rating (tinggi ke rendah)
                merged_df = merged_df.sort_values(by=["rating", "average_rating"], ascending=False)

                for _, r_row in merged_df.iterrows():
                    w_id = int(r_row["wisata_id"])
                    peer_rating = float(r_row["rating"])
                    avg_rating = float(r_row["average_rating"])

                    # Skor akhir [0..1] = kemiripan user * normalisasi rating (skala 1-5)
                    rec_score = float(np.clip(peer_sim * (peer_rating / 5.0), 0.0, 1.0))

                    # Simpan kontribusi skor terbaik untuk tiap wisata
                    if w_id not in results or rec_score > results[w_id]["similarity_score"]:
                        attr_text = ", ".join(matched_attrs) if matched_attrs else "profil umum"
                        results[w_id] = {
                            "wisata_id": w_id,
                            "nama_wisata": self.wisata_name_map.get(w_id, f"Wisata #{w_id}"),
                            "similarity_score": round(rec_score, 4),
                            "peer_sim_score": round(peer_sim, 4),
                            "peer_rating": round(peer_rating, 2),
                            "average_rating": round(avg_rating, 2),
                            "source_user_id": peer_id,
                            "alasan": (
                                f"Mirip dengan User #{peer_id} ({attr_text}, sim={peer_sim:.2f}) "
                                f"• Rating {peer_rating:.1f}"
                            ),
                        }

        # Fallback jika belum ada satu pun peer yang memiliki rating
        if not results and not self.wisata_average.empty:
            for _, row in self.wisata_average.iterrows():
                w_id = int(row["wisata_id"])
                avg_rating = float(row["average_rating"])
                results[w_id] = {
                    "wisata_id": w_id,
                    "nama_wisata": self.wisata_name_map.get(w_id, f"Wisata #{w_id}"),
                    "similarity_score": round(float(np.clip(avg_rating / 5.0, 0.0, 1.0)), 4),
                    "peer_sim_score": 0.0,
                    "peer_rating": 0.0,
                    "average_rating": round(avg_rating, 2),
                    "source_user_id": None,
                    "alasan": f"Populer umum (avg rating {avg_rating:.2f})",
                }

        return results

    def recommend_for_user(
        self,
        user_id: int,
        top_n: int = 6,
        exclude_rated: bool = True,
    ) -> List[Dict]:
        """Ambil Top-N rekomendasi menggunakan Mode 2 (Weighted Demographic Similarity)."""
        scored = self.score_all_items(user_id)
        if not scored:
            return []

        rated_ids = set()
        if exclude_rated and not self.df_interaksi.empty:
            rated_ids = set(
                self.df_interaksi.loc[self.df_interaksi["user_id"] == user_id, "wisata_id"]
                .astype(int)
                .tolist()
            )

        recommended_wisatas = [item for w_id, item in scored.items() if w_id not in rated_ids]
        recommended_wisatas.sort(
            key=lambda x: (x["similarity_score"], x["peer_sim_score"], x["average_rating"]),
            reverse=True,
        )
        return recommended_wisatas[:top_n]


demographic_engine = DemographicRecommender()


if __name__ == "__main__":
    demographic_engine.load_data()
    sample_uid = int(demographic_engine.df_users["user_id"].iloc[0])

    print(f"\n=== [Mode 1] Filter Kriteria 'preferensi_anggaran' — User ID {sample_uid} ===")
    for idx, rec in enumerate(
        demographic_engine.recommend_by_criteria(sample_uid, criteria_col="preferensi_anggaran", top_n=5),
        start=1,
    ):
        print(f"{idx}. [{rec['wisata_id']}] {rec['nama_wisata']} | {rec['alasan']}")

    print(f"\n=== [Mode 2] Top-5 User Mirip (Weighted Similarity) — User ID {sample_uid} ===")
    sim_df = demographic_engine.calculate_user_similarity(sample_uid)
    print(sim_df.head(5).to_string(index=False))

    print(f"\n=== [Mode 2] Top-5 Rekomendasi Wisata — User ID {sample_uid} ===")
    for idx, rec in enumerate(demographic_engine.recommend_for_user(sample_uid, top_n=5), start=1):
        print(f"{idx}. [{rec['wisata_id']}] {rec['nama_wisata']} | score={rec['similarity_score']} | {rec['alasan']}")