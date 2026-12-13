"""Pipeline pra-pemrosesan teks ulasan berbahasa Indonesia.

Tahapan (urutan mengikuti rancangan 3.1):
  1. case folding      : huruf kecil
  2. cleaning          : buang tautan, mention, emoji, angka, tanda baca, huruf berulang
  3. normalisasi       : ubah kata tidak baku ke baku memakai kamus dari database
  4. tokenizing        : pecah menjadi kata
  5. stopword removal  : buang kata umum (daftar dari database) dan token satu huruf
  6. stemming          : Sastrawi (lihat stemming.py)

Kamus normalisasi dan stopword dikirim Laravel pada setiap permintaan, sehingga layanan ini
tidak menyimpan keadaan dan perubahan kamus langsung berlaku tanpa mengubah kode.
"""
import re

from app.stemming import stem_words

_URL = re.compile(r"(https?://|www\.)\S+", re.IGNORECASE)
_MENTION = re.compile(r"[@#]\w+")
_NON_LETTER = re.compile(r"[^a-z\s]")  # sekaligus membuang angka, tanda baca, dan emoji
_REPEAT = re.compile(r"(.)\1{2,}")  # "baguuus" -> "bagus", sedangkan "banget" tetap utuh
_SPACES = re.compile(r"\s+")


def case_folding(text: str) -> str:
    return text.lower()


def cleaning(text: str) -> str:
    text = _URL.sub(" ", text)
    text = _MENTION.sub(" ", text)
    text = _NON_LETTER.sub(" ", text)
    text = _REPEAT.sub(r"\1", text)
    return _SPACES.sub(" ", text).strip()


def normalization(text: str, mapping: dict[str, str]) -> str:
    # Hasil pemetaan boleh lebih dari satu kata ("makasih" -> "terima kasih").
    return " ".join(mapping.get(token, token) for token in text.split())


def tokenizing(text: str) -> list[str]:
    return text.split()


def stopword_removal(tokens: list[str], stopwords: set[str]) -> list[str]:
    return [t for t in tokens if len(t) > 1 and t not in stopwords]


def run_pipeline_batch(texts: list[str], mapping: dict[str, str], stopwords: set[str]) -> list[dict]:
    """Jalankan pipeline untuk banyak teks sekaligus.

    Stemming dilakukan satu kali untuk seluruh kata unik di batch (bukan per teks), sehingga
    kata baru bisa di-stem paralel dan kata yang sama tidak diproses berulang.
    """
    staged = []
    for text in texts:
        folded = case_folding(text)
        cleaned = cleaning(folded)
        normalized = normalization(cleaned, mapping)
        tokens = tokenizing(normalized)
        staged.append((folded, cleaned, normalized, tokens, stopword_removal(tokens, stopwords)))

    stems = stem_words(word for *_, filtered in staged for word in filtered)

    return [
        {
            "case_folding": folded,
            "cleaning": cleaned,
            "normalization": normalized,
            "tokenizing": tokens,
            "stopword_removal": filtered,
            "stemming": [s for s in (stems[w] for w in filtered) if s],
        }
        for folded, cleaned, normalized, tokens, filtered in staged
    ]
