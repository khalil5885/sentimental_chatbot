// src/components/custom/message.tsx
import { motion } from 'framer-motion';
import { cx } from 'classix';
import { SparklesIcon } from './icons';
import { Markdown } from './markdown';
import { MessageActions } from './actions';
import type { Message } from '@/interfaces/interfaces';

interface PreviewMessageProps {
  message: Message;
}

export const PreviewMessage = ({ message }: PreviewMessageProps) => {
  const isUser = message.role === 'user';

  return (
    <motion.div
      className="group/message mx-auto w-full max-w-3xl px-4"
      initial={{ y: 5, opacity: 0 }}
      animate={{ y: 0, opacity: 1 }}
      data-role={message.role}
    >
      <div
        className={cx(
          'relative flex w-full gap-4',
          isUser &&
            'ml-auto w-fit max-w-2xl rounded-xl bg-zinc-700 px-3 py-2 text-white dark:bg-muted'
        )}
      >
        {isUser && message.emotion && (
          <span className="absolute -top-2 right-2 rounded-full bg-yellow-100 px-2 py-0.5 text-xs font-medium capitalize text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300">
            {message.emotion}
            {message.emotion_score != null &&
              ` (${Math.round(message.emotion_score * 100)}%)`}
          </span>
        )}

        {/* Assistant icon */}
        {!isUser && (
          <div className="size-8 flex items-center rounded-full justify-center ring-1 shrink-0 ring-border">
            <SparklesIcon size={14} />
          </div>
        )}

        <div className="flex flex-col w-full">
          {message.message && (
            <div className="flex flex-col gap-4 text-left">
              <Markdown>{message.message}</Markdown>
            </div>
          )}

          {!isUser && <MessageActions message={message} />}
        </div>
      </div>
    </motion.div>
  );
};

export const ThinkingMessage = () => {
  return (
    <motion.div
      className="w-full mx-auto max-w-3xl px-4 group/message"
      initial={{ y: 5, opacity: 0 }}
      animate={{ y: 0, opacity: 1, transition: { delay: 0.2 } }}
      data-role="assistant"
    >
      <div className="flex gap-4">
        <div className="size-8 flex items-center rounded-full justify-center ring-1 shrink-0 ring-border">
          <SparklesIcon size={14} />
        </div>
        <div className="flex items-center gap-1 text-muted-foreground">
          <div className="h-2 w-2 animate-bounce rounded-full bg-current" />
          <div className="h-2 w-2 animate-bounce rounded-full bg-current [animation-delay:0.2s]" />
          <div className="h-2 w-2 animate-bounce rounded-full bg-current [animation-delay:0.4s]" />
        </div>
      </div>
    </motion.div>
  );
};