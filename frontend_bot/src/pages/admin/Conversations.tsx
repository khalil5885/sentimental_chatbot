import { useState, useEffect } from 'react';
import { MessageSquare, ChevronDown, ChevronUp, RefreshCw, User } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { ScrollArea } from '@/components/ui/scroll-area';
import { getAdminConversations } from '@/lib/api';
import type { AdminConversation } from '@/interfaces/interfaces';
import { Markdown } from '@/components/custom/markdown';

export default function AdminConversations() {
  const [conversations, setConversations] = useState<AdminConversation[]>([]);
  const [expandedId, setExpandedId] = useState<number | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const loadConversations = async () => {
    setIsLoading(true);
    setError(null);
    try {
      const data = await getAdminConversations();
      setConversations(data);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Failed to load conversations');
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    loadConversations();
  }, []);

  const formatDate = (date: string) =>
    new Intl.DateTimeFormat('en-US', {
      month: 'short',
      day: 'numeric',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    }).format(new Date(date));

  const toggleExpand = (id: number) => {
    setExpandedId((prev) => (prev === id ? null : id));
  };

  return (
    <div className="space-y-6 p-4 md:p-6">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">Conversations</h1>
          <p className="text-muted-foreground">View all user conversations and emotions</p>
        </div>
        <button
          onClick={loadConversations}
          className="flex items-center gap-2 rounded-md border px-3 py-2 text-sm hover:bg-muted"
        >
          <RefreshCw className="h-4 w-4" />
          Refresh
        </button>
      </div>

      <Card>
        <CardHeader>
          <CardTitle className="flex items-center gap-2">
            <MessageSquare className="h-5 w-5" />
            All Conversations ({conversations.length})
          </CardTitle>
        </CardHeader>
        <CardContent>
          {isLoading ? (
            <div className="flex justify-center py-12">
              <div className="h-8 w-8 animate-spin rounded-full border-4 border-primary border-t-transparent" />
            </div>
          ) : error ? (
            <p className="py-8 text-center text-destructive">{error}</p>
          ) : conversations.length === 0 ? (
            <p className="py-8 text-center text-muted-foreground">No conversations found</p>
          ) : (
            <div className="space-y-3">
              {conversations.map((conv) => {
                const isExpanded = expandedId === conv.id;
                const messageCount = conv.messages?.length ?? 0;

                return (
                  <div key={conv.id} className="rounded-lg border">
                    <button
                      type="button"
                      onClick={() => toggleExpand(conv.id)}
                      className="flex w-full items-center justify-between gap-4 p-4 text-left hover:bg-muted/50"
                    >
                      <div className="min-w-0 flex-1">
                        <p className="font-medium truncate">{conv.title}</p>
                        <div className="mt-1 flex flex-wrap items-center gap-3 text-sm text-muted-foreground">
                          <span className="flex items-center gap-1">
                            <User className="h-3 w-3" />
                            {conv.user?.name || 'Unknown'}
                          </span>
                          <span>{messageCount} messages</span>
                          <span>{formatDate(conv.created_at)}</span>
                        </div>
                      </div>
                      {isExpanded ? (
                        <ChevronUp className="h-5 w-5 shrink-0" />
                      ) : (
                        <ChevronDown className="h-5 w-5 shrink-0" />
                      )}
                    </button>

                    {isExpanded && (
                      <div className="border-t bg-muted/20 p-4">
                        <ScrollArea className="max-h-[400px]">
                          <div className="space-y-3">
                            {(conv.messages ?? []).map((msg) => {
                              const isUser = msg.sender === 'user';
                              return (
                                <div
                                  key={msg.id}
                                  className={`rounded-lg p-3 ${
                                    isUser
                                      ? 'ml-8 bg-primary/10'
                                      : 'mr-8 bg-background border'
                                  }`}
                                >
                                  <div className="mb-1 flex items-center gap-2">
                                    <span className="text-xs font-medium uppercase text-muted-foreground">
                                      {isUser ? 'User' : 'Bot'}
                                    </span>
                                    {isUser && msg.emotion && (
                                      <span className="rounded-full bg-yellow-100 px-2 py-0.5 text-xs font-medium text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300">
                                        {msg.emotion}
                                        {msg.emotion_score != null &&
                                          ` (${Math.round(msg.emotion_score * 100)}%)`}
                                      </span>
                                    )}
                                    <span className="text-xs text-muted-foreground">
                                      {formatDate(msg.created_at)}
                                    </span>
                                  </div>
                                  <div className="prose prose-sm dark:prose-invert max-w-none">
                                    <Markdown>{msg.message}</Markdown>
                                  </div>
                                </div>
                              );
                            })}
                            {messageCount === 0 && (
                              <p className="text-center text-sm text-muted-foreground">
                                No messages in this conversation
                              </p>
                            )}
                          </div>
                        </ScrollArea>
                      </div>
                    )}
                  </div>
                );
              })}
            </div>
          )}
        </CardContent>
      </Card>
    </div>
  );
}
