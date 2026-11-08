import axios from "axios";
import { getToken } from "./tokenStorage";
import { API_BASE_URL } from "../config";

/**
 * Instance Axios terpusat untuk seluruh pemanggilan API.
 */
const api = axios.create({
  baseURL: API_BASE_URL,
  headers: {
    Accept: "application/json",
    "Content-Type": "application/json",
  },
  timeout: 15000,
});

/**
 * Sisipkan Bearer token (bila ada) pada setiap request.
 */
api.interceptors.request.use(async (config) => {
  const token = await getToken();
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

export default api;
