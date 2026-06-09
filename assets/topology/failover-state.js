import { FAILOVER_HIGHLIGHT_MS } from './constants.js';

/*
 * Tracks primary changes across polls and exposes a stable "resolved" status
 * that stays DOWN for the duration of the failover window, avoiding the brief
 * green flash that would appear when the new primary is first reported UP.
 */
export class FailoverState {
    #previousPrimaryId = null;
    #primaryDownId = null;

    /** True only on the first poll where a new primary ID is detected. */
    justDetected = false;

    /** { at: number, from: string, to: string } | null */
    current = null;

    update(topology) {
        const currentId = topology.primary?.id ?? null;

        if (topology.primary?.status === 'down') {
            this.#primaryDownId = currentId;
        }

        this.justDetected = false;

        if (
            this.#previousPrimaryId !== null
            && currentId !== null
            && currentId !== this.#previousPrimaryId
            && this.resolvedStatus(topology.primary) === 'up'
        ) {
            this.current = { at: Date.now(), from: this.#previousPrimaryId, to: currentId };
            this.justDetected = true;
        }

        if (currentId !== null) {
            this.#previousPrimaryId = currentId;
        }
    }

    /*
     * Returns 'down' if this primary was previously seen as down and its ID
     * hasn't changed — prevents a brief Sentinel race from flickering it UP.
     */
    resolvedStatus(primary) {
        if (!primary) return null;
        return primary.id === this.#primaryDownId ? 'down' : primary.status;
    }

    isActive() {
        return this.current !== null && Date.now() - this.current.at < FAILOVER_HIGHLIGHT_MS;
    }
}
