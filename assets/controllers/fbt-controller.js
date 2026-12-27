import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['checkbox', 'item', 'button', 'total', 'confirmation'];

    static values = {
        addToCartUrl: String,
        addToCartCsrf: String,
        impressionUrl: String,
        impressionCsrf: String,
        productCodes: String,
        currency: String,
        locale: String,
    };

    connect() {
        this.updateButton();
        this.trackImpression();
    }

    toggle() {
        this.updateButton();
    }

    updateButton() {
        const checked = this.getCheckedItems();
        const total = checked.reduce((sum, cb) => sum + Number(cb.dataset.price || 0), 0);

        this.checkboxTargets.forEach((cb, index) => {
            this.itemTargets[index]?.classList.toggle('opacity-50', !cb.checked);
        });
        this.totalTarget.textContent = this.formatMoney(total);
        this.buttonTarget.disabled = checked.length === 0;
    }

    formatMoney(amount) {
        try {
            return new Intl.NumberFormat(this.localeValue || 'en', {
                style: 'currency',
                currency: this.currencyValue,
            }).format(amount / 100);
        } catch (e) {
            return `${this.currencyValue} ${(amount / 100).toFixed(2)}`;
        }
    }

    getCheckedItems() {
        return this.checkboxTargets.filter((cb) => cb.checked);
    }

    async addAllToCart(event) {
        event.preventDefault();

        const checked = this.getCheckedItems();

        if (checked.length === 0) {
            return;
        }

        this.buttonTarget.disabled = true;
        this.buttonTarget.classList.add('loading');

        try {
            const response = await fetch(this.addToCartUrlValue, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': this.addToCartCsrfValue || '',
                },
                body: JSON.stringify({
                    productCode: this.productCodesValue || '',
                    variantCodes: checked.map((cb) => cb.dataset.variantCode),
                }),
            });

            if (response.ok) {
                this.showConfirmation();
            } else {
                console.error('Items could not be added to cart', response);
            }
        } catch (error) {
            console.error('Failed to add items to cart:', error);
        } finally {
            this.buttonTarget.disabled = false;
            this.buttonTarget.classList.remove('loading');
        }
    }

    showConfirmation() {
        this.confirmationTarget.classList.remove('d-none');

        setTimeout(() => {
            this.confirmationTarget.classList.add('d-none');
        }, 3000);
    }

    trackImpression() {
        if (!this.impressionUrlValue) return;

        fetch(this.impressionUrlValue, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': this.impressionCsrfValue || '' },
            body: JSON.stringify({ productCode: this.productCodesValue || '' }),
        }).catch(() => {});
    }
}
