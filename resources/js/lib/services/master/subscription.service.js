import { crud } from "$lib/crud/crud.js";

export const masterSubscriptionService = {
    async grantCourtesy(subscriptionId, payload) {
        return await crud.post(`/api/master/subscriptions/${subscriptionId}/courtesy`, payload);
    },

    async extendCourtesy(subscriptionId, payload) {
        return await crud.post(`/api/master/subscriptions/${subscriptionId}/courtesy/extend`, payload);
    },

    async revokeCourtesy(subscriptionId, payload) {
        return await crud.post(`/api/master/subscriptions/${subscriptionId}/courtesy/revoke`, payload);
    },

    async suspend(subscriptionId, payload) {
        return await crud.post(`/api/master/subscriptions/${subscriptionId}/suspend`, payload);
    },

    async unsuspend(subscriptionId, payload) {
        return await crud.post(`/api/master/subscriptions/${subscriptionId}/unsuspend`, payload);
    },

    async confirmPayment(subscriptionId, paymentId, payload = {}) {
        return await crud.post(`/api/master/subscriptions/${subscriptionId}/payments/${paymentId}/confirm`, payload);
    },

    async swap(subscriptionId, payload) {
        return await crud.post(`/api/master/subscriptions/${subscriptionId}/swap`, payload);
    },

    async blockCompany(companyId, payload) {
        return await crud.post(`/api/master/companies/${companyId}/block`, payload);
    },

    async unblockCompany(companyId, payload) {
        return await crud.post(`/api/master/companies/${companyId}/unblock`, payload);
    },

    async customize(subscriptionId, payload) {
        return await crud.post(`/api/master/subscriptions/${subscriptionId}/customize`, payload);
    },
};