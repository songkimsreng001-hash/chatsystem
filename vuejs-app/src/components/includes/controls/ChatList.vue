<template>
  <ul class="nav nav-pills nav-sidebar flex-column">
    <li class="nav-header">CHATS</li>
    <li v-for="chat in chats" :key="chat.id" class="nav-item">
      <div class="nav-link">
        <img
          :src="chat.avatar_thumbnail || emptyImage"
          class="nav-icon img-circle elevation-2"
          alt=""
        >
        <p class="mb-0 text-truncate">{{ chat.name || 'Unnamed chat' }}</p>
      </div>
    </li>
    <li v-if="chats.length === 0" class="nav-item px-3 py-2 text-muted">
      <small>No chats yet</small>
    </li>
  </ul>
</template>

<script setup>
import emptyImage from "@/assets/images/emptyImage.png";

defineProps({
  chats: {
    type: Array,
    default: () => [],
  },
});
</script>
