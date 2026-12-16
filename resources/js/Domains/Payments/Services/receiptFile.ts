/** Mirrors CreateManualPaymentAction::MAX_RECEIPT_KILOBYTES. */
const MAXIMUM_RECEIPT_BYTES = 5 * 1024 * 1024;
const SHRINK_ABOVE_BYTES = 1024 * 1024;
const MAXIMUM_SIDE = 2400;

/**
 * Phone photos are often too large to upload, so a big receipt image is redrawn as a readable JPEG.
 * PDFs, small images and anything the browser cannot decode are returned as they are.
 */
export async function shrinkReceipt(file: File): Promise<File> {
    if (!file.type.startsWith('image/') || file.size <= SHRINK_ABOVE_BYTES) return file;

    try {
        const image = await createImageBitmap(file);
        const scale = Math.min(1, MAXIMUM_SIDE / Math.max(image.width, image.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(image.width * scale);
        canvas.height = Math.round(image.height * scale);
        const context = canvas.getContext('2d');
        if (!context) return file;
        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(image, 0, 0, canvas.width, canvas.height);
        image.close();
        const blob = await new Promise<Blob | null>((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));
        if (!blob || blob.size >= file.size) return file;

        return new File([blob], `${file.name.replace(/\.[^.]+$/, '')}.jpg`, { type: 'image/jpeg' });
    } catch {
        return file;
    }
}

export function isReceiptTooLarge(file: File): boolean {
    return file.size > MAXIMUM_RECEIPT_BYTES;
}
