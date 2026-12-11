// Area script for "quiz". Owned by Agent C only.
// quizRunner: one-question-at-a-time quiz player. The countdown is cosmetic: the server owns expires_at and
// re-checks it on every answer and on submit. Answers autosave (debounced, serialised per question).

document.addEventListener('alpine:init', () => {
    window.Alpine.data('quizRunner', (config) => ({
        ids: config.ids,
        answers: config.answers || {},
        index: 0,
        flags: {},
        remaining: config.remaining, // seconds, null = untimed
        endsAt: config.remaining === null ? null : Date.now() + config.remaining * 1000,
        saveState: 'idle', // idle | saving | saved | error
        saveMessage: '',
        announce: '',
        submitting: false,
        warnedUnsaved: false,
        timers: {},
        inflight: {},
        dirty: {},
        failed: {},
        announced: {},

        init() {
            this.restore();
            if (this.endsAt !== null) {
                this.tick();
                this.ticker = setInterval(() => this.tick(), 1000);
            }
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'hidden') this.flushNow();
            });
            this.$watch('index', () => this.persist());
        },

        get total() { return this.ids.length; },
        get answeredCount() { return this.ids.filter((id) => (this.answers[id] || []).length > 0).length; },
        get unansweredCount() { return this.total - this.answeredCount; },
        get flaggedCount() { return this.ids.filter((id) => this.flags[id]).length; },
        get progress() { return this.total ? Math.round((this.answeredCount / this.total) * 100) : 0; },
        get unsavedCount() { return Object.keys(this.timers).length + Object.keys(this.dirty).length + Object.keys(this.failed).length + Object.keys(this.inflight).length; },

        get clock() {
            if (this.remaining === null) return '';
            const s = Math.max(0, this.remaining);
            const h = Math.floor(s / 3600);
            const m = String(Math.floor((s % 3600) / 60)).padStart(2, '0');
            const sec = String(s % 60).padStart(2, '0');
            return h > 0 ? `${h}:${m}:${sec}` : `${m}:${sec}`;
        },
        get urgent() { return this.remaining !== null && this.remaining <= 60; },
        get warning() { return this.remaining !== null && this.remaining <= 300; },

        tick() {
            this.remaining = Math.max(0, Math.ceil((this.endsAt - Date.now()) / 1000));
            // Few, calm announcements for screen readers (the visible timer is aria-live off).
            const marks = { 600: '10 minutes left', 300: '5 minutes left', 60: '1 minute left', 30: '30 seconds left' };
            if (marks[this.remaining] && !this.announced[this.remaining]) {
                this.announced[this.remaining] = true;
                this.announce = marks[this.remaining];
            }
            if (this.remaining <= 0 && !this.submitting) {
                clearInterval(this.ticker);
                this.announce = 'Time is up. Submitting your quiz.';
                this.submit(true);
            }
        },

        // ----- answering -----
        isSelected(qid, oid) { return (this.answers[qid] || []).includes(oid); },
        choose(qid, oid, type, checked) {
            let next;
            if (type === 'multiple') {
                const set = new Set(this.answers[qid] || []);
                checked ? set.add(oid) : set.delete(oid);
                next = [...set];
            } else {
                next = [oid];
            }
            this.answers = { ...this.answers, [qid]: next };
            this.queue(qid);
        },
        clear(qid) {
            this.answers = { ...this.answers, [qid]: [] };
            this.queue(qid);
        },

        queue(qid, delay = 350) {
            clearTimeout(this.timers[qid]);
            this.timers[qid] = setTimeout(() => { delete this.timers[qid]; this.send(qid); }, delay);
            this.saveState = 'saving';
        },

        async send(qid) {
            if (this.inflight[qid]) { this.dirty[qid] = true; return; }
            delete this.dirty[qid];
            this.saveState = 'saving';
            const run = window.axios.put(config.answerUrl, { question_id: qid, option_ids: this.answers[qid] || [] })
                .then((res) => {
                    delete this.failed[qid];
                    if (typeof res.data.remaining === 'number' && this.endsAt !== null) {
                        this.endsAt = Date.now() + res.data.remaining * 1000; // resync with the server clock
                    }
                })
                .catch((err) => {
                    const status = err.response?.status;
                    if (status === 409 && err.response.data?.redirect) { window.location.href = err.response.data.redirect; return; }
                    this.failed[qid] = true;
                    this.saveMessage = status === 419 ? 'Session expired. Reload the page.'
                        : status === 422 ? 'That answer could not be saved.'
                        : 'Offline? Retrying…';
                    if (status !== 419 && status !== 422) {
                        setTimeout(() => { if (this.failed[qid]) this.send(qid); }, status === 429 ? 6000 : 3000);
                    }
                })
                .finally(() => {
                    delete this.inflight[qid];
                    if (this.dirty[qid]) { this.send(qid); return; }
                    if (this.unsavedCount === 0) { this.saveState = 'saved'; this.saveMessage = ''; }
                    else if (Object.keys(this.failed).length) { this.saveState = 'error'; }
                });
            this.inflight[qid] = run;
            return run;
        },

        flushNow() {
            Object.keys(this.timers).forEach((qid) => {
                clearTimeout(this.timers[qid]);
                delete this.timers[qid];
                this.send(Number(qid));
            });
        },

        async flush() {
            this.flushNow();
            Object.keys(this.failed).forEach((qid) => this.send(Number(qid)));
            for (let i = 0; i < 4 && Object.keys(this.inflight).length; i++) {
                await Promise.allSettled(Object.values(this.inflight));
            }
        },

        // ----- navigation -----
        go(i) {
            if (i < 0 || i >= this.total) return;
            this.index = i;
            this.$nextTick(() => document.getElementById('qh-' + i)?.focus({ preventScroll: false }));
        },
        next() { this.go(this.index + 1); },
        prev() { this.go(this.index - 1); },
        toggleFlag(qid) {
            this.flags = { ...this.flags, [qid]: !this.flags[qid] };
            this.persist();
        },
        state(i) {
            const qid = this.ids[i];
            return ((this.answers[qid] || []).length ? 'answered' : 'open') + (this.flags[qid] ? ' flagged' : '');
        },
        paletteLabel(i) {
            const qid = this.ids[i];
            return `Question ${i + 1}, ${(this.answers[qid] || []).length ? 'answered' : 'not answered'}${this.flags[qid] ? ', flagged for review' : ''}`;
        },

        // ----- submit -----
        async submit(force = false) {
            if (this.submitting) return;
            if (!force) {
                await this.flush();
                if (this.unsavedCount > 0 && !this.warnedUnsaved) {
                    this.warnedUnsaved = true; // second click goes through; the server scores what it has
                    return;
                }
            } else {
                await Promise.race([this.flush(), new Promise((r) => setTimeout(r, 2500))]);
            }
            this.submitting = true;
            try { localStorage.removeItem(this.key()); } catch (e) { /* ignore */ }
            this.$refs.submitForm.submit();
        },

        // ----- local view state (position and flags only; answers live on the server) -----
        key() { return 'winup-quiz-' + config.uuid; },
        persist() {
            try { localStorage.setItem(this.key(), JSON.stringify({ index: this.index, flags: this.flags })); } catch (e) { /* ignore */ }
        },
        restore() {
            try {
                const saved = JSON.parse(localStorage.getItem(this.key()) || 'null');
                if (saved) {
                    this.index = Math.min(Math.max(0, saved.index || 0), this.total - 1);
                    this.flags = saved.flags || {};
                }
            } catch (e) { /* ignore */ }
        },
    }));
});
