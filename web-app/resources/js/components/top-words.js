// Daftar kata dan bigram paling sering, dengan pilihan sentimen.

export default ({ words, bigrams }) => ({
    words,
    bigrams,
    sentiment: 'positive',

    get wordList() {
        return this.words[this.sentiment].slice(0, 20);
    },

    get bigramList() {
        return this.bigrams[this.sentiment].slice(0, 12);
    },

    width(count, list) {
        return list.length ? Math.max(4, Math.round((count / list[0][1]) * 100)) : 0;
    },

    get barClass() {
        return { positive: 'bg-positive', neutral: 'bg-neutral', negative: 'bg-negative' }[this.sentiment];
    },
});
