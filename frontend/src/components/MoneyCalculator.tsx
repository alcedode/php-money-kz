'use client';

import React, { useState } from 'react';
import type { CalculateResponse, ConvertResponse, HistoryEntry, Operation, Rounding } from '@/types/money';

interface MoneyCalculatorProps {
    apiBase?: string;
}

const CURRENCIES = ['AOA', 'USD', 'EUR', 'GBP', 'ZAR', 'BRL', 'JPY'] as const;

export function MoneyCalculator({
    apiBase = process.env.NEXT_PUBLIC_API_BASE_URL ?? 'http://127.0.0.1:8000/api/v1/money',
}: MoneyCalculatorProps): React.JSX.Element {
    const [operation, setOperation] = useState<Operation>('add');
    const [left, setLeft] = useState<string>('26500.00');
    const [right, setRight] = useState<string>('3975.00');
    const [currency, setCurrency] = useState<string>('AOA');
    const [rounding, setRounding] = useState<Rounding>('half_up');
    const [calcResult, setCalcResult] = useState<CalculateResponse | null>(null);
    const [calcError, setCalcError] = useState<string | null>(null);
    const [loadingCalc, setLoadingCalc] = useState<boolean>(false);

    const [convAmount, setConvAmount] = useState<string>('100.00');
    const [convFrom, setConvFrom] = useState<string>('USD');
    const [convTo, setConvTo] = useState<string>('AOA');
    const [convRate, setConvRate] = useState<string>('912.50');
    const [convResult, setConvResult] = useState<ConvertResponse | null>(null);
    const [loadingConv, setLoadingConv] = useState<boolean>(false);

    const [history, setHistory] = useState<HistoryEntry[]>([]);

    const handleCalculate = async (event: React.FormEvent): Promise<void> => {
        event.preventDefault();
        setLoadingCalc(true);
        setCalcError(null);
        try {
            const res = await fetch(`${apiBase}/calculate`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ operation, left, right, currency, rounding }),
            });
            const data = (await res.json()) as CalculateResponse & { error?: string };
            if (!res.ok) {
                setCalcError(data.error ?? 'Calculation failed.');
                return;
            }
            setCalcResult(data);
            setHistory((prev) => [
                {
                    id: `${Date.now()}-${Math.random()}`,
                    summary: `${left} ${operation} ${right} (${currency})`,
                    exact: data.result.formatted,
                    floatRef: data.float_comparison,
                },
                ...prev.slice(0, 9),
            ]);
        } catch {
            setCalcError('Could not connect to the PHP Money API.');
        } finally {
            setLoadingCalc(false);
        }
    };

    const handleConvert = async (event: React.FormEvent): Promise<void> => {
        event.preventDefault();
        setLoadingConv(true);
        setCalcError(null);
        try {
            const res = await fetch(`${apiBase}/convert`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({
                    amount: convAmount,
                    from: convFrom,
                    to: convTo,
                    rate: convRate,
                    rounding,
                }),
            });
            const data = (await res.json()) as ConvertResponse & { error?: string };
            if (!res.ok) {
                setCalcError(data.error ?? 'Conversion failed.');
                return;
            }
            setConvResult(data);
        } catch {
            setCalcError('Could not connect to the PHP Money conversion API.');
        } finally {
            setLoadingConv(false);
        }
    };

    return (
        <div className="space-y-6">
            {calcError !== null && (
                <div role="alert" className="rounded-lg border border-rose-500/40 bg-rose-950/50 px-4 py-3 text-sm text-rose-200">
                    {calcError}
                </div>
            )}

            <div className="grid gap-6 lg:grid-cols-2">
                <section className="rounded-xl border border-slate-800 bg-slate-900/60 p-6">
                    <h2 className="text-lg font-semibold text-white">Exact Monetary Calculator (PHP bcmath)</h2>
                    <p className="mt-1 text-xs text-slate-400">
                        Zero financial math runs in JavaScript. Every operation executes on the PHP backend via alcedode/php-money-kz.
                    </p>

                    <form onSubmit={handleCalculate} className="mt-4 grid gap-3 sm:grid-cols-2">
                        <input
                            aria-label="Left amount"
                            type="text"
                            value={left}
                            onChange={(e) => setLeft(e.target.value)}
                            className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                        />
                        <input
                            aria-label="Right amount"
                            type="text"
                            value={right}
                            onChange={(e) => setRight(e.target.value)}
                            className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                        />
                        <select
                            aria-label="Operation"
                            value={operation}
                            onChange={(e) => setOperation(e.target.value as Operation)}
                            className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                        >
                            <option value="add">Add (+)</option>
                            <option value="subtract">Subtract (-)</option>
                            <option value="multiply">Multiply (×)</option>
                            <option value="divide">Divide (÷)</option>
                        </select>
                        <select
                            aria-label="Currency"
                            value={currency}
                            onChange={(e) => setCurrency(e.target.value)}
                            className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                        >
                            {CURRENCIES.map((c) => (
                                <option key={c} value={c}>{c}</option>
                            ))}
                        </select>
                        <select
                            aria-label="Rounding Mode"
                            value={rounding}
                            onChange={(e) => setRounding(e.target.value as Rounding)}
                            className="sm:col-span-2 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                        >
                            <option value="half_up">HALF_UP</option>
                            <option value="half_down">HALF_DOWN</option>
                            <option value="half_even">HALF_EVEN (Banker&apos;s)</option>
                            <option value="ceiling">CEILING</option>
                            <option value="floor">FLOOR</option>
                            <option value="truncate">TRUNCATE</option>
                        </select>
                        <button
                            type="submit"
                            disabled={loadingCalc}
                            className="sm:col-span-2 rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-emerald-400 disabled:opacity-50"
                        >
                            {loadingCalc ? 'Computing on PHP Backend...' : 'Calculate Exact Result'}
                        </button>
                    </form>

                    {calcResult !== null && (
                        <div data-testid="calc-result" className="mt-4 rounded-lg border border-emerald-500/30 bg-emerald-950/30 p-4">
                            <div className="text-2xl font-bold text-emerald-300">{calcResult.result.formatted}</div>
                            <div className="mt-1 text-xs text-slate-300">
                                Exact decimal: <code>{calcResult.result.amount}</code> · Minor units: <code>{calcResult.minor_units}</code>
                            </div>
                            {calcResult.float_comparison !== null && (
                                <div className="mt-1 text-xs text-amber-300">
                                    IEEE 754 float reference: <code>{calcResult.float_comparison}</code>
                                </div>
                            )}
                        </div>
                    )}
                </section>

                <section className="rounded-xl border border-slate-800 bg-slate-900/60 p-6">
                    <h2 className="text-lg font-semibold text-white">Exact Currency Converter</h2>
                    <form onSubmit={handleConvert} className="mt-4 grid gap-3 sm:grid-cols-2">
                        <input
                            aria-label="Conversion amount"
                            type="text"
                            value={convAmount}
                            onChange={(e) => setConvAmount(e.target.value)}
                            className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                        />
                        <input
                            aria-label="Exchange rate"
                            type="text"
                            value={convRate}
                            onChange={(e) => setConvRate(e.target.value)}
                            placeholder="Exact rate"
                            className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                        />
                        <select
                            aria-label="From currency"
                            value={convFrom}
                            onChange={(e) => setConvFrom(e.target.value)}
                            className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                        >
                            {CURRENCIES.map((c) => <option key={c} value={c}>{c}</option>)}
                        </select>
                        <select
                            aria-label="To currency"
                            value={convTo}
                            onChange={(e) => setConvTo(e.target.value)}
                            className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                        >
                            {CURRENCIES.map((c) => <option key={c} value={c}>{c}</option>)}
                        </select>
                        <button
                            type="submit"
                            disabled={loadingConv}
                            className="sm:col-span-2 rounded-lg bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-white disabled:opacity-50"
                        >
                            {loadingConv ? 'Converting...' : 'Convert Currency'}
                        </button>
                    </form>

                    {convResult !== null && (
                        <div data-testid="convert-result" className="mt-4 rounded-lg border border-slate-700 bg-slate-950 p-4 text-sm">
                            <span className="text-slate-400">{convResult.source.formatted}</span>
                            <span className="mx-2 text-slate-500">→</span>
                            <span className="text-lg font-bold text-white">{convResult.converted.formatted}</span>
                        </div>
                    )}
                </section>
            </div>

            <section className="rounded-xl border border-slate-800 bg-slate-900/60 p-6">
                <h2 className="text-sm font-semibold uppercase tracking-wider text-slate-400">Calculation History</h2>
                {history.length === 0 ? (
                    <p className="mt-2 text-xs text-slate-500">No calculations run yet in this session.</p>
                ) : (
                    <ul className="mt-3 divide-y divide-slate-800 text-sm">
                        {history.map((item) => (
                            <li key={item.id} className="flex items-center justify-between py-2">
                                <span className="text-slate-300">{item.summary}</span>
                                <span className="font-semibold text-emerald-300">{item.exact}</span>
                            </li>
                        ))}
                    </ul>
                )}
            </section>
        </div>
    );
}
