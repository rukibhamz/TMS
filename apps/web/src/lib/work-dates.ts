// Calendar dates in TMS are local days. UTC conversion changes the day around midnight.
export function localDay(date = new Date()) {
  const pad = (number: number) => String(number).padStart(2, "0");
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

export function shiftDay(day: string, days: number) {
  const date = new Date(day + "T12:00:00");
  date.setDate(date.getDate() + days);
  return localDay(date);
}

export function monday(day: string) {
  return shiftDay(day, -((new Date(day + "T12:00:00").getDay() + 6) % 7));
}

export function shortDay(day: string) {
  return new Date(day + "T12:00:00").toLocaleDateString("en-GB", {
    day: "numeric",
    month: "short",
    year: day.slice(0, 4) === localDay().slice(0, 4) ? undefined : "numeric",
  });
}
