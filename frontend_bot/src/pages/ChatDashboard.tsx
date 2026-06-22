import { useState, useEffect, useRef } from 'react';
import { Link } from 'react-router-dom';
import { Sidebar } from '@/components/custom/sidebar';
import { PreviewMessage, ThinkingMessage } from '@/components/custom/message';
import { ChatInput } from '@/components/custom/chatinput';
import { UserLayout } from '@/layouts/UserLayout';
import { ScrollArea } from '@/components/ui/scroll-area';
import {
  getChats,
  getMessages,
  sendMessage as apiSendMessage,
  createChat,
  deleteChat,
  mapBackendRole,
  type Chat,
  type SendMessageResponse,
} from '@/lib/api';
import type { Message } from '@/interfaces/interfaces';
import { useAuth } from '@/hooks/useAuth';

export default function ChatDashboard() {
  const { user } = useAuth();
  const [sidebarOpen, setSidebarOpen] = useState(false);
  const [chats, setChats] = useState<Chat[]>([]);
  const [activeChatId, setActiveChatId] = useState<number | null>(null);
  const [messages, setMessages] = useState<Message[]>([]);
  const [isLoadingMessages, setIsLoadingMessages] = useState(false);
  const [isSending, setIsSending] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [question, setQuestion] = useState('');
  const [refreshTrigger, setRefreshTrigger] = useState(0);

  const messagesEndRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const fetchChats = async () => {
      try {
        const data = await getChats();
        setChats(data);
        if (data.length > 0 && activeChatId === null) {
          setActiveChatId(data[0].id);
        }
      } catch {
        setError('Could not load conversations');
      }
    };
    fetchChats();
  }, [refreshTrigger]);

  useEffect(() => {
    if (!activeChatId) {
      setMessages([]);
      return;
    }

    const fetchMessages = async () => {
      setIsLoadingMessages(true);
      setError(null);
      try {
        const data = await getMessages(activeChatId);
        setMessages(data);
      } catch {
        setError('Could not load messages');
      } finally {
        setIsLoadingMessages(false);
      }
    };
    fetchMessages();
  }, [activeChatId]);

  useEffect(() => {
    messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
  }, [messages, isSending]);

  const handleSubmit = async (text?: string) => {
    const messageText = text || question;
    if (!messageText.trim() || isSending) return;

    let currentChatId = activeChatId;

    if (!currentChatId) {
      try {
        const newChat = await createChat({ title: messageText.slice(0, 50) });
        currentChatId = newChat.id;
        setChats((prev) => [newChat, ...prev]);
        setActiveChatId(newChat.id);
        setRefreshTrigger((t) => t + 1);
      } catch {
        setError('Failed to create conversation. Please try again.');
        return;
      }
    }

    const tempId = Date.now().toString();
    const tempUserMsg: Message = {
      id: tempId,
      role: 'user',
      message: messageText,
      emotion: null,
    };

    setMessages((prev) => [...prev, tempUserMsg]);
    setIsSending(true);
    setQuestion('');

    try {
      const response: SendMessageResponse = await apiSendMessage(currentChatId!, {
        message: messageText,
      });

      const userMsg = response.user_message;
      const botMsg = response.bot_message;

      if (!userMsg?.message || !botMsg?.message) {
        throw new Error('Invalid response from server');
      }

      const realUserMsg: Message = {
        id: String(userMsg.id),
        role: mapBackendRole(userMsg),
        message: userMsg.message,
        emotion: userMsg.emotion || response.emotion?.emotion || null,
        emotion_score: userMsg.emotion_score ?? response.emotion?.score ?? null,
      };

      const botMsgFinal: Message = {
        id: String(botMsg.id),
        role: mapBackendRole(botMsg),
        message: botMsg.message,
        emotion: botMsg.emotion ?? null,
      };

      setMessages((prev) => {
        const updated = prev.map((msg) => (msg.id === tempId ? realUserMsg : msg));
        return [...updated, botMsgFinal];
      });
    } catch (err) {
      setMessages((prev) => prev.filter((msg) => msg.id !== tempId));
      setError(err instanceof Error ? err.message : 'Failed to send message');
    } finally {
      setIsSending(false);
    }
  };

  const handleSelectChat = (chatId: number) => {
    setActiveChatId(chatId);
    setSidebarOpen(false);
    setError(null);
  };

  const handleDeleteChat = async (chatId: number) => {
    try {
      await deleteChat(chatId);
      setChats((prev) => prev.filter((c) => c.id !== chatId));
      if (activeChatId === chatId) {
        const remaining = chats.filter((c) => c.id !== chatId);
        setActiveChatId(remaining[0]?.id ?? null);
        setMessages([]);
      }
      setRefreshTrigger((t) => t + 1);
    } catch {
      setError('Failed to delete conversation');
    }
  };

  const handleNewChat = async () => {
    try {
      const newChat = await createChat({ title: 'New Conversation' });
      setChats((prev) => [newChat, ...prev]);
      setActiveChatId(newChat.id);
      setMessages([]);
      setRefreshTrigger((t) => t + 1);
      setSidebarOpen(false);
    } catch {
      setError('Failed to create conversation');
    }
  };

  const activeTitle =
    activeChatId != null
      ? chats.find((c) => c.id === activeChatId)?.title || 'Chat'
      : 'AI Assistant';

  return (
    <div className="flex h-screen overflow-hidden bg-background">
      <Sidebar
        isOpen={sidebarOpen}
        onClose={() => setSidebarOpen(false)}
        onSelectChat={handleSelectChat}
        onDeleteChat={handleDeleteChat}
        onNewChat={handleNewChat}
        activeChatId={activeChatId}
        refreshTrigger={refreshTrigger}
      />

      <UserLayout title={activeTitle} onMenuClick={() => setSidebarOpen(true)}>
        {user?.role === 'admin' && (
          <div className="hidden border-b px-4 py-1 text-right md:block">
            <Link to="/admin" className="text-xs text-primary hover:underline">
              Admin Panel
            </Link>
          </div>
        )}

        <ScrollArea className="flex-1 p-4">
          {isLoadingMessages ? (
            <div className="flex h-full min-h-[200px] items-center justify-center">
              <div className="h-6 w-6 animate-spin rounded-full border-2 border-primary border-t-transparent" />
            </div>
          ) : error && messages.length === 0 ? (
            <div className="flex h-full min-h-[200px] flex-col items-center justify-center gap-2 text-destructive">
              <div className="rounded-lg bg-destructive/10 p-4 text-center">
                <p className="font-semibold">Error</p>
                <p className="text-sm">{error}</p>
                <button
                  onClick={() => setError(null)}
                  className="mt-2 rounded-md bg-destructive px-3 py-1 text-sm text-destructive-foreground"
                >
                  Dismiss
                </button>
              </div>
            </div>
          ) : messages.length === 0 ? (
            <div className="flex h-full min-h-[200px] flex-col items-center justify-center text-center text-muted-foreground">
              <p className="text-lg">No messages yet</p>
              <p className="text-sm">Start a conversation by typing below</p>
            </div>
          ) : (
            <div className="space-y-4">
              {messages.map((msg) => (
                <PreviewMessage key={msg.id} message={msg} />
              ))}
              {isSending && <ThinkingMessage />}
              <div ref={messagesEndRef} />
            </div>
          )}
        </ScrollArea>

        {error && messages.length > 0 && (
          <div className="border-t bg-destructive/10 px-4 py-2 text-sm text-destructive">
            {error}
            <button onClick={() => setError(null)} className="ml-2 underline">
              Dismiss
            </button>
          </div>
        )}

        <div className="border-t p-4">
          <ChatInput
            question={question}
            setQuestion={setQuestion}
            onSubmit={handleSubmit}
            isLoading={isSending}
          />
        </div>
      </UserLayout>
    </div>
  );
}
