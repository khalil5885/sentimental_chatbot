import { ReactNode } from 'react';

interface UserLayoutProps {
  children: ReactNode;
  title: string;
  onMenuClick: () => void;
}

export function UserLayout({ children, title, onMenuClick }: UserLayoutProps) {
  return (
    <div className="flex flex-1 flex-col overflow-hidden">
      <header className="flex h-14 shrink-0 items-center justify-between border-b px-4 md:px-6">
        <button
          onClick={onMenuClick}
          className="rounded-md p-2 hover:bg-accent md:hidden"
          aria-label="Open sidebar"
        >
          <svg
            xmlns="http://www.w3.org/2000/svg"
            width="20"
            height="20"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
          >
            <line x1="4" x2="20" y1="12" y2="12" />
            <line x1="4" x2="20" y1="6" y2="6" />
            <line x1="4" x2="20" y1="18" y2="18" />
          </svg>
        </button>
        <h1 className="text-lg font-semibold">{title}</h1>
        <div className="w-8 md:hidden" />
      </header>
      {children}
    </div>
  );
}
