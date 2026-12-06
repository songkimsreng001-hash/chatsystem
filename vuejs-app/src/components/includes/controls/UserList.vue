<template>
  <ul class="nav nav-pills nav-sidebar flex-column">
    <li class="nav-header">AVAILABLE USERS</li>
    <li v-for="user in users" :key="user.id" class="nav-item">
      <div class="nav-link">
        <img
          :src="user.profile_thumbnail || emptyImage"
          class="nav-icon img-circle elevation-2"
          alt=""
        >
        <p class="mb-0 text-truncate">{{ user.name }}</p>
      </div>
    </li>
    <li v-if="users.length === 0" class="nav-item px-3 py-2 text-muted">
      <small>No users found</small>
    </li>
  </ul>
</template>

<script setup>
import emptyImage from "@/assets/images/emptyImage.png";

defineProps({
  users: {
    type: Array,
    default: () => [],
  },
});
</script>
