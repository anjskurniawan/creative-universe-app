const columns = ["Task ID", "Task name", "Assigned agent", "Task status", "Attempt count", "Timestamp", "Duration"] as const;

// FigCraft 12753.
export function TaskHistoryColumnHeader() {
  return (
    <thead className="bg-[#f5f5f7] text-left text-[11px] leading-[14px] font-semibold text-black/70 group-data-[appearance=dark]/history:bg-[#303033] group-data-[appearance=dark]/history:text-white/75">
      <tr>{columns.map((column) => <th key={column} scope="col" className="h-[38px] px-2 py-2 font-semibold first:pl-5 last:pr-5">{column}</th>)}</tr>
    </thead>
  );
}
