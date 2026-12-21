/**
 * Queues clicks and sends them to the component's method as one array, one request at a time,
 * so a run of clicks during a slow request can't go past Livewire's payload.max_calls.
 * A failed batch is put back and retried after 2, 4 and 8 seconds.
 */
export default function batchedCall(method, wait = 250, retryDelays = [2000, 4000, 8000]) {
    return {
        batchedIds: [],
        batchedTimer: null,
        batchedSending: false,
        batchedFailures: 0,

        queue(id) {
            this.batchedIds.push(id);
            this.batchedFailures = 0;

            this.scheduleSend(wait);
        },

        scheduleSend(delay) {
            clearTimeout(this.batchedTimer);
            this.batchedTimer = setTimeout(() => this.sendQueued(), delay);
        },

        async sendQueued() {
            if (this.batchedSending) {
                return;
            }

            this.batchedSending = true;

            try {
                while (this.batchedIds.length > 0) {
                    const ids = this.batchedIds.splice(0);

                    try {
                        await this.$wire.call(method, ids);
                        this.batchedFailures = 0;
                    } catch {
                        this.batchedIds.unshift(...ids);

                        if (this.batchedFailures < retryDelays.length) {
                            this.scheduleSend(retryDelays[this.batchedFailures++]);
                        }

                        return;
                    }
                }
            } finally {
                this.batchedSending = false;
            }
        },
    };
}
