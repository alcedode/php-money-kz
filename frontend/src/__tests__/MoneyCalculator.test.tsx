import React from 'react';
import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { MoneyCalculator } from '@/components/MoneyCalculator';

describe('MoneyCalculator', () => {
    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('delegates calculation and conversion to the PHP Money REST API', async () => {
        const user = userEvent.setup();

        vi.spyOn(globalThis, 'fetch').mockImplementation(async (input) => {
            const url = String(input);
            if (url.endsWith('/calculate')) {
                return new Response(
                    JSON.stringify({
                        operation: 'add',
                        result: { amount: '30475.00', currency: 'AOA', minor_unit: 2, formatted: '30 475,00 Kz' },
                        minor_units: 3047500,
                        float_comparison: '30475',
                        rounding: 'half_up',
                    }),
                    { status: 200, headers: { 'Content-Type': 'application/json' } },
                );
            }
            return new Response(
                JSON.stringify({
                    source: { amount: '100.00', currency: 'USD', minor_unit: 2, formatted: '$100.00' },
                    converted: { amount: '91250.00', currency: 'AOA', minor_unit: 2, formatted: '91 250,00 Kz' },
                    rate: '912.50',
                    rounding: 'half_up',
                }),
                { status: 200, headers: { 'Content-Type': 'application/json' } },
            );
        });

        render(<MoneyCalculator apiBase="http://localhost:8000/api/v1/money" />);

        await user.click(screen.getByRole('button', { name: /calculate exact result/i }));
        await waitFor(() => {
            expect(screen.getByTestId('calc-result')).toHaveTextContent('30 475,00 Kz');
        });

        await user.click(screen.getByRole('button', { name: /convert currency/i }));
        await waitFor(() => {
            expect(screen.getByTestId('convert-result')).toHaveTextContent('91 250,00 Kz');
        });
    });
});
