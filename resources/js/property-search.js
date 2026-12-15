export default function propertySearch() {
    let timer, request
    return {
        items: [],
        active: -1,
        open: false,
        close() {
            clearTimeout(timer)
            request?.abort()
            this.open = false
            this.active = -1
        },
        schedule() {
            this.close()
            const input = this.$refs.input
            if (input.value.trim().length < 2) return
            timer = setTimeout(async () => {
                const params = new URLSearchParams(new FormData(input.form))
                request = new AbortController()
                const { signal } = request
                try {
                    const url = input.closest('[data-suggestions]').dataset.suggestions
                    const response = await fetch(`${url}?${params}`, {
                        headers: { Accept: 'application/json' }, signal,
                    })
                    if (!response.ok) return
                    const results = await response.json()
                    if (signal.aborted || document.activeElement !== input) return
                    this.items = results
                    this.open = true
                } catch {
                    // Si fallan las sugerencias, el formulario GET sigue disponible.
                    if (!signal.aborted) this.close()
                }
            }, 300)
        },
        keys(event) {
            if (event.isComposing) return
            if (event.key === 'Escape' && this.open) {
                event.preventDefault()
                this.close()
            } else if (event.key === 'Enter') {
                if (this.active >= 0) {
                    event.preventDefault()
                    this.choose(this.active)
                }
                this.close()
            } else if (this.open && this.items.length && ['ArrowUp', 'ArrowDown'].includes(event.key)) {
                event.preventDefault()
                const count = this.items.length
                this.active = event.key === 'ArrowDown' ? (this.active + 1) % count : (this.active <= 0 ? count - 1 : this.active - 1)
                document.getElementById(`${this.$refs.input.id}-option-${this.active}`)?.scrollIntoView({ block: 'nearest' })
            }
        },
        choose(i) {
            window.location.assign(this.items[i].url)
        },
    }
}
