export interface Message {
  id: string;
  role: 'user' | 'assistant';
  message: string;
  created_at?: string;
  emotion?: string | null;
  emotion_score?: number | null;
}

/** @deprecated Use Message instead */
export type message = Message;

export interface PaginatedResponse<T> {
  data: T[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
}

export interface AdminUser {
  id: number;
  name: string;
  email: string;
  role: 'user' | 'admin';
  created_at: string;
  updated_at: string;
  chats_count?: number;
}

export interface AdminConversation {
  id: number;
  user_id: number;
  title: string;
  created_at: string;
  updated_at: string;
  user: AdminUser;
  messages: Array<{
    id: number;
    chat_id: number;
    sender: string;
    message: string;
    emotion?: string | null;
    emotion_score?: number | null;
    created_at: string;
  }>;
}

export interface EmotionDetectionResult {
  text: string;
  top_emotion: string;
  confidence: number;
  emotions: Array<{ label: string; score: number }>;
}
