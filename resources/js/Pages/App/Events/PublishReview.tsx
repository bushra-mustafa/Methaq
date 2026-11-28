interface PublishReviewText {
    id: string;
    content: string;
}

interface PublishReviewProps {
    title: string;
    eventDateLabel: string;
    expiryLabel: string;
    /** Visible text layers of the card, with their current content. */
    textLayers: PublishReviewText[];
    confirmed: boolean;
    onConfirmedChange: (confirmed: boolean) => void;
}

/** What the owner checks before publishing: the details the guests will read on the invitation. */
export function PublishReview({ title, eventDateLabel, expiryLabel, textLayers, confirmed, onConfirmedChange }: PublishReviewProps) {
    return <section className="presentation-publish-review" aria-labelledby="publish-review-title">
        <h2 id="publish-review-title">مراجعة البيانات قبل النشر</h2>
        <dl>
            <div><dt>اسم المناسبة</dt><dd>{title}</dd></div>
            <div><dt>موعد المناسبة</dt><dd>{eventDateLabel}</dd></div>
            <div><dt>ينتهي الرابط</dt><dd>{expiryLabel}</dd></div>
        </dl>
        {textLayers.length > 0 && <div>
            <h3>نصوص البطاقة</h3>
            <ul>{textLayers.map((layer) => <li key={layer.id}>{layer.content}</li>)}</ul>
        </div>}
        <label className="presentation-publish-confirm-check">
            <input type="checkbox" checked={confirmed} onChange={(event) => onConfirmedChange(event.currentTarget.checked)} />
            <span>راجعت البيانات وأتأكد من صحتها</span>
        </label>
    </section>;
}
