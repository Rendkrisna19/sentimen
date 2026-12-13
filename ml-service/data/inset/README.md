# InSet (Indonesia Sentiment Lexicon)

`positive.tsv` dan `negative.tsv` berasal dari https://github.com/fajri91/InSet

Dibuat oleh Fajri Koto dan Gemala Y. Rahmaningtyas:
"InSet Lexicon: Evaluation of a Word List for Indonesian Sentiment Analysis in Microblogs", IALP 2017.

Kolom: `word` dan `weight` (-5 sampai +5). Sitasi makalah di atas pada bab metodologi bila leksikon ini dipakai.

## Penyesuaian domain (`overrides.tsv`)

InSet disusun dari teks umum/media sosial, sehingga banyak kata yang netral atau bernada positif pada ulasan
rumah sakit justru diberi bobot negatif (mis. "sakit" -5, "ruang" -3, "periksa" -5, "bagus" -2 setelah dijumlah).
`overrides.tsv` menggantikan bobot kata-kata tersebut: kata netral domain (sakit, ruang, rawat, dokter, ...)
diberi bobot 0, dan kata sentimen inti (bagus, ramah, cepat, bersih, kecewa, ...) diberi bobot yang sesuai.
File ini dapat diedit; hasil pelabelan perlu diperiksa dan dikoreksi manual lewat halaman Pelabelan.
Bila skripsi memakai InSet, jelaskan penyesuaian ini pada bab metodologi.
