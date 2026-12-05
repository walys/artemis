
import api from '$lib/axios';

export const adminAuthService = {
    async login(credentials) {
        await api.get('/sanctum/csrf-cookie');

        const response = await api.post(
            '/api/admin/login',
            credentials,
        );

        return response.data;
    },

    async me() {
        const response = await api.get('/api/admin/me');

        return response.data;
    },

    async logout() {
        await api.post('/api/admin/logout');
    },
};
