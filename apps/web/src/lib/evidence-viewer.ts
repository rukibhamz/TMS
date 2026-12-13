export type EvidencePreviewKind =
  | "image"
  | "pdf"
  | "text"
  | "office"
  | "unsupported";

export function evidencePreviewKind(
  mimeType: string | null | undefined,
  fileName: string,
): EvidencePreviewKind {
  const mime = (mimeType ?? "").toLowerCase();
  const ext = fileName.split(".").pop()?.toLowerCase() ?? "";

  if (
    mime.startsWith("image/") ||
    ["jpg", "jpeg", "png", "gif", "webp", "bmp", "svg"].includes(ext)
  ) {
    return "image";
  }

  if (mime === "application/pdf" || ext === "pdf") {
    return "pdf";
  }

  if (
    mime.startsWith("text/") ||
    ["txt", "csv", "md", "json", "log"].includes(ext)
  ) {
    return "text";
  }

  if (
    [
      "doc",
      "docx",
      "xls",
      "xlsx",
      "ppt",
      "pptx",
      "odt",
      "ods",
      "odp",
    ].includes(ext) ||
    mime.includes("officedocument") ||
    mime.includes("msword") ||
    mime.includes("ms-excel") ||
    mime.includes("ms-powerpoint")
  ) {
    return "office";
  }

  return "unsupported";
}
