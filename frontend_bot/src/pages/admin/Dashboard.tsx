import { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import {
  Users,
  MessageSquare,
  MessageCircle,
  TrendingUp,
  Smile,
  Frown,
  Angry,
  Meh,
  Heart,
  Clock,
  User,
  Mail,
} from 'lucide-react';
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card';
import { ScrollArea } from '@/components/ui/scroll-area';
import { getDashboardStats, type DashboardStats } from '@/lib/api';

const emotionColors: Record<string, string> = {
  happy: 'bg-green-500',
  sad: 'bg-blue-500',
  angry: 'bg-red-500',
  neutral: 'bg-gray-500',
  satisfied: 'bg-purple-500',
  excited: 'bg-yellow-500',
  frustrated: 'bg-orange-500',
  stress: 'bg-orange-400',
};

const emotionIcons: Record<string, React.ReactNode> = {
  happy: <Smile className="h-4 w-4" />,
  sad: <Frown className="h-4 w-4" />,
  angry: <Angry className="h-4 w-4" />,
  neutral: <Meh className="h-4 w-4" />,
  satisfied: <Heart className="h-4 w-4" />,
};

export default function AdminDashboard() {
  const [data, setData] = useState<DashboardStats | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const fetchDashboardData = async () => {
    setIsLoading(true);
    setError(null);
    try {
      const response = await getDashboardStats();
      setData(response);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Failed to load dashboard data');
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    fetchDashboardData();
  }, []);

  const emotionDistribution = data?.emotion_distribution ?? [];
  const recentChats = data?.recent_chats ?? [];
  const totalEmotions = emotionDistribution.reduce((sum, item) => sum + item.count, 0);

  const formatDate = (dateString: string) =>
    new Intl.DateTimeFormat('en-US', {
      month: 'short',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    }).format(new Date(dateString));

  const getInitials = (name: string) =>
    name
      .split(' ')
      .map((word) => word[0])
      .join('')
      .toUpperCase()
      .slice(0, 2);

  if (isLoading) {
    return (
      <div className="flex h-full items-center justify-center p-8">
        <div className="h-8 w-8 animate-spin rounded-full border-4 border-primary border-t-transparent" />
      </div>
    );
  }

  if (error) {
    return (
      <div className="flex h-full items-center justify-center p-8">
        <div className="text-center">
          <p className="font-semibold text-destructive">Error loading dashboard</p>
          <p className="text-sm text-muted-foreground">{error}</p>
          <button
            onClick={fetchDashboardData}
            className="mt-4 rounded-md bg-primary px-4 py-2 text-sm text-primary-foreground"
          >
            Try Again
          </button>
        </div>
      </div>
    );
  }

  if (!data) return null;

  return (
    <div className="space-y-6 p-4 md:p-6">
      <div>
        <h1 className="text-2xl font-bold tracking-tight">Dashboard</h1>
        <p className="text-muted-foreground">Overview of your chatbot analytics</p>
      </div>

      <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
        <Card>
          <CardContent className="flex items-center justify-between p-6">
            <div>
              <p className="text-sm font-medium text-muted-foreground">Total Users</p>
              <p className="text-2xl font-bold">{data.total_users}</p>
            </div>
            <div className="rounded-full bg-primary/10 p-3">
              <Users className="h-6 w-6 text-primary" />
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardContent className="flex items-center justify-between p-6">
            <div>
              <p className="text-sm font-medium text-muted-foreground">Total Chats</p>
              <p className="text-2xl font-bold">{data.total_chats}</p>
            </div>
            <div className="rounded-full bg-blue-500/10 p-3">
              <MessageCircle className="h-6 w-6 text-blue-500" />
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardContent className="flex items-center justify-between p-6">
            <div>
              <p className="text-sm font-medium text-muted-foreground">Total Messages</p>
              <p className="text-2xl font-bold">{data.total_messages}</p>
            </div>
            <div className="rounded-full bg-green-500/10 p-3">
              <MessageSquare className="h-6 w-6 text-green-500" />
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardContent className="flex items-center justify-between p-6">
            <div>
              <p className="text-sm font-medium text-muted-foreground">Avg Messages/Chat</p>
              <p className="text-2xl font-bold">
                {data.total_chats > 0 ? Math.round(data.total_messages / data.total_chats) : 0}
              </p>
            </div>
            <div className="rounded-full bg-purple-500/10 p-3">
              <TrendingUp className="h-6 w-6 text-purple-500" />
            </div>
          </CardContent>
        </Card>
      </div>

      <div className="grid gap-6 lg:grid-cols-2">
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <Smile className="h-5 w-5" />
              Emotion Distribution
            </CardTitle>
          </CardHeader>
          <CardContent>
            {emotionDistribution.length === 0 ? (
              <p className="text-center text-muted-foreground">No emotion data available</p>
            ) : (
              <div className="space-y-4">
                {emotionDistribution.map((item) => {
                  const percentage =
                    totalEmotions > 0 ? Math.round((item.count / totalEmotions) * 100) : 0;
                  const color = emotionColors[item.emotion.toLowerCase()] || 'bg-gray-500';

                  return (
                    <div key={item.emotion} className="space-y-1">
                      <div className="flex items-center justify-between text-sm">
                        <div className="flex items-center gap-2">
                          {emotionIcons[item.emotion.toLowerCase()] || <Meh className="h-4 w-4" />}
                          <span className="capitalize">{item.emotion}</span>
                        </div>
                        <span className="font-medium">
                          {item.count} ({percentage}%)
                        </span>
                      </div>
                      <div className="h-2 w-full rounded-full bg-muted">
                        <div
                          className={`h-2 rounded-full ${color}`}
                          style={{ width: `${percentage}%` }}
                        />
                      </div>
                    </div>
                  );
                })}
                <div className="border-t pt-3 text-sm text-muted-foreground">
                  Total emotions analyzed: {totalEmotions}
                </div>
              </div>
            )}
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <Clock className="h-5 w-5" />
              Recent Chats
            </CardTitle>
          </CardHeader>
          <CardContent>
            <ScrollArea className="h-[300px] pr-4">
              {recentChats.length === 0 ? (
                <p className="py-8 text-center text-muted-foreground">No recent chats</p>
              ) : (
                <div className="space-y-3">
                  {recentChats.map((chat) => (
                    <Link
                      key={chat.id}
                      to="/admin/conversations"
                      className="flex items-start gap-3 rounded-lg border p-3 transition-colors hover:bg-muted/50"
                    >
                      <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-sm font-medium text-primary">
                        {getInitials(chat.user.name)}
                      </div>
                      <div className="min-w-0 flex-1">
                        <div className="flex items-center justify-between">
                          <p className="truncate font-medium">{chat.title}</p>
                          <span className="ml-2 whitespace-nowrap text-xs text-muted-foreground">
                            {formatDate(chat.created_at)}
                          </span>
                        </div>
                        <div className="flex flex-wrap items-center gap-3 text-sm text-muted-foreground">
                          <span className="flex items-center gap-1">
                            <User className="h-3 w-3" />
                            {chat.user.name}
                          </span>
                          <span className="flex items-center gap-1">
                            <Mail className="h-3 w-3" />
                            {chat.user.email}
                          </span>
                          <span
                            className={`rounded-full px-2 py-0.5 text-xs ${
                              chat.user.role === 'admin'
                                ? 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400'
                                : 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400'
                            }`}
                          >
                            {chat.user.role}
                          </span>
                        </div>
                      </div>
                    </Link>
                  ))}
                </div>
              )}
            </ScrollArea>
          </CardContent>
        </Card>
      </div>

      <div className="flex justify-end">
        <button
          onClick={fetchDashboardData}
          className="rounded-md bg-primary px-4 py-2 text-sm text-primary-foreground hover:bg-primary/90"
        >
          Refresh Data
        </button>
      </div>
    </div>
  );
}
