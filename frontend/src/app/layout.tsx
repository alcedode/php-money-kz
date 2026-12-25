import type { Metadata } from 'next';
import './globals.css';

export const metadata: Metadata = {
    title: 'php-money-kz — Exact Monetary Arithmetic Console',
    description: 'Interactive Next.js console backed by the framework-agnostic PHP bcmath library alcedode/php-money-kz.',
};

export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>): React.JSX.Element {
    return (
        <html lang="en">
            <body className="min-h-screen bg-slate-950 text-slate-100 antialiased">{children}</body>
        </html>
    );
}
