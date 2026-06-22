import axios, { AxiosError, AxiosInstance, AxiosResponse } from 'axios';
import type { AdminConversation, AdminUser, EmotionDetectionResult, PaginatedResponse } from '@/interfaces/interfaces';

const API_BASE_URL = import.meta.env.VITE_API_URL || 'http://backend_bot.test';

const api: AxiosInstance = axios.create({
  baseURL: `${API_BASE_URL}/api`,
  withCredentials: true,
  timeout: 60000, // 60 seconds — accounts for AI response time
  headers: {
    'X-Requested-With': 'XMLHttpRequest',
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
});

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

api.interceptors.response.use(
  (response) => response,
  (error: AxiosError) => {
    if (error.response?.status === 401) {
      const currentPath = window.location.pathname;
      const url = error.config?.url || '';
      const isAuthRequest =
        url.includes('/login') || url.includes('/logout') || url.includes('/register');

      if (!currentPath.includes('/login') && !currentPath.includes('/register') && !isAuthRequest) {
        localStorage.removeItem('token');
        localStorage.removeItem('user');
        window.location.href = '/login';
      }
    }

    return Promise.reject(error);
  }
);

export const fetchCsrfCookie = async (): Promise<void> => {
  await axios.get(`${API_BASE_URL}/sanctum/csrf-cookie`, { withCredentials: true });
};

export interface User {
  id: number;
  name: string;
  email: string;
  email_verified_at?: string | null;
  created_at: string;
  updated_at: string;
  role?: 'user' | 'admin';
}

export interface Chat {
  id: number;
  user_id: number;
  title: string;
  created_at: string;
  updated_at: string;
}

export interface BackendMessage {
  id: number;
  chat_id: number;
  user_id?: number;
  sender?: string;
  role?: string;
  message: string;
  created_at: string;
  emotion?: string | null;
  emotion_score?: number | null;
}

export interface KnowledgeBaseItem {
  id: number;
  title: string;
  content: string;
  category?: string | null;
  created_at: string;
  updated_at: string;
}

export interface DashboardStats {
  total_users: number;
  total_chats: number;
  total_messages: number;
  emotion_distribution?: Array<{
    emotion: string;
    count: number;
  }>;
  recent_chats?: Array<{
    id: number;
    user_id: number;
    title: string;
    created_at: string;
    updated_at: string;
    user: {
      id: number;
      name: string;
      email: string;
      role: string;
      created_at: string;
      updated_at: string;
    };
  }>;
  active_today?: number;
}

export interface LoginCredentials {
  email: string;
  password: string;
}

export interface RegisterData {
  name: string;
  email: string;
  password: string;
  password_confirmation: string;
}

export interface CreateChatData {
  title?: string;
}

export interface SendMessageData {
  message: string;
}

export interface CreateKnowledgeItemData {
  question: string;
  answer: string;
  category?: string;
}

export interface UpdateKnowledgeItemData extends CreateKnowledgeItemData {}

export interface AuthResponse {
  user: User;
  token: string;
  access_token?: string;
}

export interface SendMessageResponse {
  user_message: BackendMessage;
  bot_message: BackendMessage;
  emotion?: {
    emotion: string;
    score: number;
    confidence?: string;
    all_emotions?: unknown[];
    source?: string;
  };
  error?: string;
  status?: string;
  error_message?: string;
}

export const mapBackendRole = (msg: BackendMessage): 'user' | 'assistant' => {
  const raw = msg.role || msg.sender || 'user';
  if (raw === 'bot' || raw === 'assistant') return 'assistant';
  return 'user';
};

export const mapBackendMessage = (msg: BackendMessage) => ({
  id: String(msg.id),
  role: mapBackendRole(msg),
  message: msg.message,
  created_at: msg.created_at,
  emotion: msg.emotion ?? null,
  emotion_score: msg.emotion_score ?? null,
});

const mapKnowledgeFromApi = (item: KnowledgeBaseItem) => ({
  id: item.id,
  question: item.title,
  answer: item.content,
  category: item.category ?? undefined,
  created_at: item.created_at,
  updated_at: item.updated_at,
});

export type KnowledgeBaseEntry = ReturnType<typeof mapKnowledgeFromApi>;

export const getCurrentUser = async (): Promise<User> => {
  const response = await api.get('/user/me');
  return response.data;
};

export const login = async (credentials: LoginCredentials): Promise<AuthResponse> => {
  await fetchCsrfCookie();
  const response = await axios.post(`${API_BASE_URL}/login`, credentials, {
    withCredentials: true,
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
  });

  const token = response.data.token || response.data.access_token;
  const user = response.data.user;

  if (token) {
    localStorage.setItem('token', token);
  }
  if (user) {
    localStorage.setItem('user', JSON.stringify(user));
  }

  return { user, token };
};

export const register = async (data: RegisterData): Promise<AuthResponse> => {
  await fetchCsrfCookie();
  await axios.post(`${API_BASE_URL}/register`, data, {
    withCredentials: true,
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
  });

  return login({ email: data.email, password: data.password });
};

export const logout = async (): Promise<void> => {
  const token = localStorage.getItem('token');
  try {
    await axios.post(
      `${API_BASE_URL}/logout`,
      {},
      {
        withCredentials: true,
        headers: {
          Accept: 'application/json',
          ...(token ? { Authorization: `Bearer ${token}` } : {}),
        },
      }
    );
  } catch (error) {
    console.warn('Logout API call failed:', error);
  } finally {
    localStorage.removeItem('token');
    localStorage.removeItem('user');
  }
};

export const getUser = async (): Promise<User> => {
  const response: AxiosResponse<User> = await api.get('/user');
  return response.data;
};

export const getChats = async (): Promise<Chat[]> => {
  const response = await api.get('/chats');
  return response.data;
};

export const createChat = async (data?: CreateChatData): Promise<Chat> => {
  const response: AxiosResponse<Chat> = await api.post('/chats', data || {});
  return response.data;
};

export const deleteChat = async (chatId: number): Promise<void> => {
  await api.delete(`/chats/${chatId}`);
};

export const getMessages = async (chatId: number) => {
  const response: AxiosResponse<BackendMessage[]> = await api.get(`/chats/${chatId}/messages`);
  return response.data.map(mapBackendMessage);
};

export const sendMessage = async (
  chatId: number,
  data: SendMessageData
): Promise<SendMessageResponse> => {
  const response: AxiosResponse<SendMessageResponse> = await api.post(
    `/chats/${chatId}/messages`,
    data
  );
  return response.data;
};

export const detectEmotion = async (text: string): Promise<EmotionDetectionResult> => {
  const response: AxiosResponse<EmotionDetectionResult> = await api.post('/emotion/detect', {
    text,
  });
  return response.data;
};

export const getDashboardStats = async (): Promise<DashboardStats> => {
  const response: AxiosResponse<DashboardStats> = await api.get('/admin/dashboard');
  return response.data;
};

export const getUsers = async (): Promise<AdminUser[]> => {
  const response: AxiosResponse<PaginatedResponse<AdminUser>> = await api.get('/admin/users');
  return response.data.data;
};

export const getAdminConversations = async (): Promise<AdminConversation[]> => {
  const response: AxiosResponse<PaginatedResponse<AdminConversation>> =
    await api.get('/admin/conversations');
  return response.data.data;
};

export const getKnowledgeBase = async (search?: string): Promise<KnowledgeBaseEntry[]> => {
  const params = search ? { search } : {};
  const response: AxiosResponse<KnowledgeBaseItem[]> = await api.get('/admin/knowledge-base', {
    params,
  });
  return response.data.map(mapKnowledgeFromApi);
};

export const createKnowledgeItem = async (
  data: CreateKnowledgeItemData
): Promise<KnowledgeBaseEntry> => {
  const response: AxiosResponse<KnowledgeBaseItem> = await api.post('/admin/knowledge-base', {
    title: data.question,
    content: data.answer,
    category: data.category,
  });
  return mapKnowledgeFromApi(response.data);
};

export const updateKnowledgeItem = async (
  id: number,
  data: UpdateKnowledgeItemData
): Promise<KnowledgeBaseEntry> => {
  const response: AxiosResponse<KnowledgeBaseItem> = await api.put(
    `/admin/knowledge-base/${id}`,
    {
      title: data.question,
      content: data.answer,
      category: data.category,
    }
  );
  return mapKnowledgeFromApi(response.data);
};

export const deleteKnowledgeItem = async (id: number): Promise<void> => {
  await api.delete(`/admin/knowledge-base/${id}`);
};

export const searchKnowledgeBase = async (query: string): Promise<KnowledgeBaseEntry[]> => {
  const response: AxiosResponse<KnowledgeBaseItem[]> = await api.get('/knowledge-base/search', {
    params: { q: query },
  });
  return response.data.map(mapKnowledgeFromApi);
};

export interface ApiError {
  message: string;
  errors?: Record<string, string[]>;
  status?: number;
}

export const extractApiError = (error: unknown): ApiError => {
  if (axios.isAxiosError(error)) {
    const data = error.response?.data as { message?: string; errors?: Record<string, string[]> };
    return {
      message: data?.message || error.message || 'An unexpected error occurred',
      errors: data?.errors,
      status: error.response?.status,
    };
  }
  if (error instanceof Error) {
    return { message: error.message };
  }
  return { message: 'Network error or unknown issue' };
};

export const checkBackendHealth = async (): Promise<boolean> => {
  try {
    await axios.get(`${API_BASE_URL}/up`, { timeout: 3000 });
    return true;
  } catch {
    return false;
  }
};

export default api;
