import dayjs from "dayjs";
import "dayjs/locale/id";

dayjs.locale("id");

export const formatDate = (date: string | Date) => {
  return dayjs(date).format("D MMMM YYYY");
};

export const formatDateForInput = (dateString: string) => {
  if (!dateString) return "";

  // Handle database format "2025-06-10 08:00:00"
  // Replace space with 'T' and remove seconds
  const formatted = dateString.replace(' ', 'T').slice(0, 16);

  return formatted; // Returns "2025-06-10T08:00"
};

export const getCurrentDateTime = (): string => {
  const now = dayjs();
  const dayName = now.format("dddd"); // Senin, Selasa, dst.
  const date = now.format("D MMMM YYYY");
  const time = now.format("HH:mm");
  return `${dayName}, ${date} · ${time} WIB`;
};