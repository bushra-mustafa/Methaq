import { useState } from 'react';

interface TransferReferenceCopyProps {
    reference: string;
}

type CopyState = 'idle' | 'copied' | 'failed';

export function TransferReferenceCopy({ reference }: TransferReferenceCopyProps) {
    const [copyState, setCopyState] = useState<CopyState>('idle');

    async function copyReference(): Promise<void> {
        try {
            await navigator.clipboard.writeText(reference);
            setCopyState('copied');
        } catch {
            setCopyState('failed');
        }
    }

    return <div className="payment-reference">
        <span>رقم مرجع التحويل</span>
        <strong dir="ltr">{reference}</strong>
        <p>يُكتب هذا الرقم في ملاحظة التحويل لتسهيل مطابقة المبلغ.</p>
        <button type="button" className="account-secondary" onClick={() => { void copyReference(); }}>نسخ المرجع</button>
        <span role="status" aria-live="polite">
            {copyState === 'copied' && 'تم نسخ المرجع.'}
            {copyState === 'failed' && 'تعذّر النسخ. يُرجى نسخ الرقم يدوياً.'}
        </span>
    </div>;
}
