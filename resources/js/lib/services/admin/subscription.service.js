import api from '$lib/axios';

export const adminSubscriptionService = {
    async upgrade(payload) {
        const response = await api.post('/api/admin/subscription/upgrade', payload);
        return response.data;
    },

    async downgrade(payload) {
        const response = await api.post('/api/admin/subscription/downgrade', payload);
        return response.data;
    },

    async cancelScheduledDowngrade(payload = {}) {
        const response = await api.post('/api/admin/subscription/cancel-scheduled-downgrade', payload);
        return response.data;
    },

    async cancel(payload = {}) {
        const response = await api.post('/api/admin/subscription/cancel', payload);
        return response.data;
    },

    async reactivate(payload = {}) {
        const response = await api.post('/api/admin/subscription/reactivate', payload);
        return response.data;
    },

    async payments() {
        const response = await api.get('/api/admin/subscription/payments');
        return response.data.payments;
    },
};