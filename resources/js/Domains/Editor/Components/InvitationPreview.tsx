import type { EditorAsset } from '../../../Types/Editor';
import type { PresentationCard } from '../../../Types/PresentationCard';
import { useEffect, useRef, useState } from 'react';
import type { DesignDocument } from '../../../Types/DesignDocument';
import { InvitationPlayer } from './InvitationPlayer';

interface Props { assets: EditorAsset[]; cardParts?: PresentationCard | null; scene: DesignDocument['scene']; palette: DesignDocument['palette']; cardUrl: string; title: string; onClose: () => void; rsvpEnabled?: boolean }

export function InvitationPreview({ onClose, rsvpEnabled = false, ...invitation }: Props) {
    const dialog = useRef<HTMLDialogElement>(null);
    const [viewport, setViewport] = useState<'phone' | 'desktop'>('phone');
    useEffect(() => {
        const previousFocus = document.activeElement;
        const element = dialog.current;
        element?.showModal();
        return () => {
            element?.close();
            if (previousFocus instanceof HTMLElement) previousFocus.focus();
        };
    }, []);
    return <dialog ref={dialog} className="invitation-preview-dialog" aria-label="معاينة الدعوة كضيف" onCancel={(event) => { event.preventDefault(); onClose(); }}>
        <header className="invitation-preview-toolbar" dir="rtl"><div><strong>معاينة كضيف</strong><small>مسودتك الحالية · قبل النشر</small></div><div className="invitation-preview-devices" role="group" aria-label="حجم المعاينة"><button type="button" aria-pressed={viewport === 'phone'} onClick={() => setViewport('phone')}>هاتف</button><button type="button" aria-pressed={viewport === 'desktop'} onClick={() => setViewport('desktop')}>كمبيوتر</button></div><button type="button" onClick={onClose}>رجوع للتعديل ×</button></header>
        <div className="invitation-preview-surround">
            <InvitationPlayer {...invitation} viewport={viewport} />
            {rsvpEnabled && <section className="mx-auto mt-4 w-full max-w-md rounded-2xl bg-white p-4 text-sm text-stone-800 shadow-sm" aria-labelledby="invitation-preview-rsvp-title">
                <h2 id="invitation-preview-rsvp-title" className="text-base font-semibold">تأكيد الحضور</h2>
                <p className="mt-1 text-xs text-stone-500">هكذا يظهر النموذج للضيوف. المعاينة لا ترسل أي رد.</p>
                <fieldset disabled className="mt-3 grid gap-3">
                    <legend className="sr-only">بيانات الرد</legend>
                    <label className="grid gap-1">الاسم الكامل<input type="text" placeholder="الاسم الكامل" className="rounded-lg border border-stone-300 px-3 py-2" /></label>
                    <div className="flex flex-wrap gap-2" role="group" aria-label="حالة الحضور">
                        <button type="button" className="rounded-full border border-stone-300 px-3 py-1.5">سأحضر</button>
                        <button type="button" className="rounded-full border border-stone-300 px-3 py-1.5">ربما</button>
                        <button type="button" className="rounded-full border border-stone-300 px-3 py-1.5">لن أتمكن</button>
                    </div>
                </fieldset>
            </section>}
        </div>
    </dialog>;
}
