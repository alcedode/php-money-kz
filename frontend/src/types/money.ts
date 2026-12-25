export type Operation = 'add' | 'subtract' | 'multiply' | 'divide';
export type Rounding = 'half_up' | 'half_down' | 'half_even' | 'ceiling' | 'floor' | 'truncate';

export interface MoneyValueDto {
    amount: string;
    currency: string;
    minor_unit: number;
    formatted: string;
}

export interface CalculateResponse {
    operation: Operation;
    result: MoneyValueDto;
    minor_units: number;
    float_comparison: string | null;
    rounding: Rounding;
}

export interface ConvertResponse {
    source: MoneyValueDto;
    converted: MoneyValueDto;
    rate: string;
    rounding: Rounding;
}

export interface HistoryEntry {
    id: string;
    summary: string;
    exact: string;
    floatRef: string | null;
}
