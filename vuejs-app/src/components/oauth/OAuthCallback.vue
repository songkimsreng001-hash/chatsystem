<template></template>
<script setup>
import { onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { LoadingModal, MessageModal, CloseModal } from "@/functions/swal";
import { apiOAuthExchangeToken } from "@/functions/api/oauth";
import { useUserStore } from "@/stores/user";

const userStore = useUserStore();
const router = useRouter();
const route = useRoute();

onMounted(async () => {
  try {
    LoadingModal("Processing authentication...");
    const error = route.query.error;
    if (error === 'google_oauth_failed') {
      return MessageModal({ icon: "error", title: "Error", text: "Google authentication failed. Please try again." }, () => {
        return router.replace({ name: 'auth.signin' });
      });
    }

    if (error === 'github_oauth_failed') {
      return MessageModal({ icon: "error", title: "Error", text: "GitHub authentication failed. Please try again." }, () => {
        return router.replace({ name: 'auth.signin' });
      });
    }

    if (error === 'account_disabled') {
      return MessageModal({ icon: "error", title: "Error", text: "Your account has been disabled. Please contact support." }, () => {
        return router.replace({ name: 'auth.signin' });
      });
    }

    const token = route.query.token;
    if (!token) {
      return MessageModal({ icon: "error", title: "Error", text: "Authentication failed. No token provided." }, () => {
        return router.replace({ name: 'auth.signin' });
      });
    }

    const response = await apiOAuthExchangeToken(token);
    userStore.setState(response.data.user);
    userStore.setSanctumToken(response.data.token);
    CloseModal();
    return router.replace({ name: 'dashboard' });
  } catch (e) {
    return MessageModal({ icon: "error", title: "Error", text: e.response?.data?.message || "Authentication failed. Please try again." }, () => {
      return router.replace({ name: 'auth.signin' });
    });
  }
});
</script>