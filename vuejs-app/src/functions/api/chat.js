import axios from 'axios';

const APP_API_URL = import.meta.env.VITE_APP_API_URL;

export function apiGetChats(params = {}) {
  return axios.get(`${APP_API_URL}/chats`, { params });
}

export function apiGetChatUsers(params = {}) {
  return axios.get(`${APP_API_URL}/chats/users`, { params });
}
