import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['accept'];

    static values = {
        shownUrl: String,
        acceptUrl: String,
        declineUrl: String,
        csrf: String,
    };

    connect() {
        this.post(this.shownUrlValue);
    }

    async accept(event) {
        event.preventDefault();
        this.acceptTarget.disabled = true;

        await this.post(this.acceptUrlValue);

        // The cart is a live component: reload so the new line and totals show
        window.location.reload();
    }

    decline(event) {
        event.preventDefault();
        this.post(this.declineUrlValue);
        this.element.remove();
    }

    post(url) {
        return fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-Token': this.csrfValue || '' },
        }).catch(() => null);
    }
}
