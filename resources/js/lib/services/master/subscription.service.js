import api from '$lib/axios';

export const masterSubscriptionService = {
    async grantCourtesy(subscriptionId, payload) {
        const response = await api.post(
            `/api/master/subscriptions/${subscriptionId}/courtesy`,
            payload
        );
        return response.data;
    },

    async extendCourtesy(subscriptionId, payload) {
        const response = await api.post(
            `/api/master/subscriptions/${subscriptionId}/courtesy/extend`,
            payload
        );
        return response.data;
    },

    async revokeCourtesy(subscriptionId, payload) {
        const response = await api.post(
            `/api/master/subscriptions/${subscriptionId}/courtesy/revoke`,
            payload
        );
        return response.data;
    },

    async suspend(subscriptionId, payload) {
        const response = await api.post(
            `/api/master/subscriptions/${subscriptionId}/suspend`,
            payload
        );
        return response.data;
    },

    async unsuspend(subscriptionId, payload) {
        const response = await api.post(
            `/api/master/subscriptions/${subscriptionId}/unsuspend`,
            payload
        );
        return response.data;
    },

    async confirmPayment(subscriptionId, paymentId, payload = {}) {
        const response = await api.post(
            `/api/master/subscriptions/${subscriptionId}/payments/${paymentId}/confirm`,
            payload
        );
        return response.data;
    },

    async swap(subscriptionId, payload) {
        const response = await api.post(
            `/api/master/subscriptions/${subscriptionId}/swap`,
            payload
        );
        return response.data;
    },

    async blockCompany(companyId, payload) {
        const response = await api.post(
            `/api/master/companies/${companyId}/block`,
            payload
        );
        return response.data;
    },

    async unblockCompany(companyId, payload) {
        const response = await api.post(
            `/api/master/companies/${companyId}/unblock`,
            payload
        );
        return response.data;
    },
};