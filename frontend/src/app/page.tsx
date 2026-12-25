import React from 'react';
import { MoneyCalculator } from '@/components/MoneyCalculator';

export default function HomePage(): React.JSX.Element {
    return (
        <main className="mx-auto max-w-6xl px-4 py-10 sm:px-6">
            <header className="mb-8 border-b border-slate-800 pb-6">
                <span className="inline-flex rounded-full bg-emerald-500/15 px-3 py-1 text-xs font-medium text-emerald-300">
                    alcedode/php-money-kz
                </span>
                <h1 className="mt-2 text-2xl font-bold text-white">Exact Monetary Arithmetic &amp; Kwanza Console</h1>
                <p className="mt-1 text-sm text-slate-400">
                    Pure PHP 8.2+ bcmath library + Laravel REST API + Next.js App Router TypeScript UI.
                </p>
            </header>
            <MoneyCalculator />
        </main>
    );
}
