const MAX_SIDE = 1600;

/** Makes the photo smaller before sending: mobile internet on a site is slow. Also applies the camera rotation. */
export async function shrinkPhoto(file: File): Promise<Blob> {
    const image = await createImageBitmap(file);
    const scale = Math.min(1, MAX_SIDE / Math.max(image.width, image.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(image.width * scale);
    canvas.height = Math.round(image.height * scale);
    canvas.getContext('2d')?.drawImage(image, 0, 0, canvas.width, canvas.height);
    image.close();
    return new Promise((resolve, reject) => {
        canvas.toBlob((blob) => { if (blob) resolve(blob); else reject(new Error('The photo cannot be read')); }, 'image/jpeg', 0.82);
    });
}
