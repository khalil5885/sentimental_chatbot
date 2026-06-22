import { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { MessageSquare, Plus, LogOut, X, Trash2, Shield } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { ScrollArea } from '@/components/ui/scroll-area';
import { ThemeToggle } from '@/components/custom/theme-toggle';
import { useAuth } from '@/hooks/useAuth';
import { getChats } from '@/lib/api';

interface SidebarProps {
  isOpen: boolean;
  onClose: () => void;
  onSelectChat: (chatId: number) => void;
  onDeleteChat: (chatId: number) => void;
  onNewChat: () => void;
  activeChatId: number | null;
  refreshTrigger: number;
}

interface ChatItem {
  id: number;
  title: string;
  created_at: string;
}

export function Sidebar({
  isOpen,
  onClose,
  onSelectChat,
  onDeleteChat,
  onNewChat,
  activeChatId,
  refreshTrigger,
}: SidebarProps) {
  const [chats, setChats] = useState<ChatItem[]>([]);
  const [isLoading, setIsLoading] = useState(false);
  const { logout, user } = useAuth();

  useEffect(() => {
    const fetchChats = async () => {
      setIsLoading(true);
      try {
        const data = await getChats();
        setChats(data);
      } catch (error) {
        console.error('Failed to fetch chats:', error);
      } finally {
        setIsLoading(false);
      }
    };
    fetchChats();
  }, [refreshTrigger]);

  const handleLogout = async () => {
    await logout();
    window.location.href = '/login';
  };

  const handleDelete = (e: React.MouseEvent, chatId: number) => {
    e.stopPropagation();
    if (confirm('Delete this conversation?')) {
      onDeleteChat(chatId);
      setChats((prev) => prev.filter((c) => c.id !== chatId));
    }
  };

  return (
    <>
      {isOpen && (
        <div className="fixed inset-0 z-40 bg-black/50 md:hidden" onClick={onClose} />
      )}

      <aside
        className={`fixed inset-y-0 left-0 z-50 flex w-72 flex-col border-r bg-background transition-transform duration-300 ease-in-out md:relative md:translate-x-0 ${
          isOpen ? 'translate-x-0' : '-translate-x-full'
        }`}
      >
        <div className="flex h-14 items-center justify-between border-b px-4">
          <h2 className="font-semibold">Conversations</h2>
          <Button variant="ghost" size="icon" onClick={onClose} className="md:hidden">
            <X className="h-4 w-4" />
          </Button>
        </div>

        <div className="p-4">
          <Button onClick={onNewChat} className="w-full gap-2">
            <Plus className="h-4 w-4" />
            New Chat
          </Button>
        </div>

        <ScrollArea className="flex-1 px-2">
          {isLoading ? (
            <div className="flex items-center justify-center py-8">
              <div className="h-6 w-6 animate-spin rounded-full border-2 border-primary border-t-transparent" />
            </div>
          ) : chats.length === 0 ? (
            <div className="py-8 text-center text-sm text-muted-foreground">
              No conversations yet
            </div>
          ) : (
            <div className="space-y-1">
              {chats.map((chat) => (
                <div key={chat.id} className="group relative">
                  <Button
                    variant={activeChatId === chat.id ? 'secondary' : 'ghost'}
                    className="w-full justify-start gap-2 pr-10"
                    onClick={() => {
                      onSelectChat(chat.id);
                      onClose();
                    }}
                  >
                    <MessageSquare className="h-4 w-4 shrink-0" />
                    <span className="truncate">{chat.title}</span>
                  </Button>
                  <button
                    type="button"
                    onClick={(e) => handleDelete(e, chat.id)}
                    className="absolute right-2 top-1/2 -translate-y-1/2 rounded p-1 opacity-0 transition-opacity hover:bg-destructive/10 group-hover:opacity-100"
                    aria-label="Delete conversation"
                  >
                    <Trash2 className="h-3.5 w-3.5 text-destructive" />
                  </button>
                </div>
              ))}
            </div>
          )}
        </ScrollArea>

        <div className="space-y-3 border-t p-4">
          <div className="flex items-center gap-3 rounded-lg bg-muted/50 p-2">
            <div className="flex h-8 w-8 items-center justify-center rounded-full bg-primary/10">
              <span className="text-sm font-medium text-primary">
                {user?.email?.[0]?.toUpperCase() || user?.name?.[0]?.toUpperCase() || '?'}
              </span>
            </div>
            <div className="min-w-0 flex-1 truncate">
              {user ? (
                <>
                  <p className="truncate text-sm font-medium">{user.name || user.email}</p>
                  <p className="text-xs text-muted-foreground">
                    {user.role === 'admin' ? 'Admin' : 'User'}
                  </p>
                </>
              ) : (
                <p className="text-sm text-muted-foreground">Not logged in</p>
              )}
            </div>
          </div>

          {user?.role === 'admin' && (
            <Link to="/admin">
              <Button variant="outline" className="w-full gap-2">
                <Shield className="h-4 w-4" />
                Admin Panel
              </Button>
            </Link>
          )}

          <div className="flex items-center justify-between">
            <span className="text-sm text-muted-foreground">Theme</span>
            <ThemeToggle />
          </div>

          <Button
            variant="outline"
            className="w-full gap-2 text-destructive hover:bg-destructive/10 hover:text-destructive"
            onClick={handleLogout}
          >
            <LogOut className="h-4 w-4" />
            Logout
          </Button>
        </div>
      </aside>
    </>
  );
}
