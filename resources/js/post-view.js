/**
 * Reports one view after the post has been on screen for a few seconds in a row.
 * Leaving the tab or the page before then starts the wait over.
 */
export default function postView(url, seconds) {
    return {
        timer: null,
        controller: new AbortController(),

        init() {
            document.addEventListener('visibilitychange', () => this.wait(), { signal: this.controller.signal });

            this.wait();
        },

        wait() {
            clearTimeout(this.timer);

            if (document.visibilityState === 'visible') {
                this.timer = setTimeout(() => this.report(), seconds * 1000);
            }
        },

        report() {
            this.controller.abort();

            window.axios.post(url).catch(() => {});
        },

        destroy() {
            clearTimeout(this.timer);
            this.controller.abort();
        },
    };
}
