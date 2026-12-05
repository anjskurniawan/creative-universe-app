"use client";

import { focusRing } from "../focusRing";
import { HistorySelect } from "./HistorySelect";

export type TaskHistoryPaginationProps = {
  totalRecords: number; page: number; pageCount: number; pageSize: number; pageSizes?: readonly number[];
  onPageChange: (page: number) => void; onPageSizeChange: (pageSize: number) => void;
};

export const defaultPageSizes = [10, 25, 50] as const;

// FigCraft 12836.
export function TaskHistoryPagination({ totalRecords, page, pageCount, pageSize, pageSizes = defaultPageSizes, onPageChange, onPageSizeChange }: TaskHistoryPaginationProps) {
  const button = `h-9 rounded-full bg-[#f0f0f2] px-4 font-medium hover:enabled:bg-[#e8e8ec] disabled:opacity-45 group-data-[appearance=dark]/history:bg-[#38383b] group-data-[appearance=dark]/history:hover:enabled:bg-[#414145] ${focusRing}`;
  return (
    <nav aria-label="Task history pagination" className="flex flex-wrap items-center justify-between gap-x-5 gap-y-3 text-[13px] leading-4">
      <div className="flex flex-wrap items-center gap-x-3.5 gap-y-2">
        <span role="status">{totalRecords} total {totalRecords === 1 ? "record" : "records"}</span>
        <span aria-hidden="true">Rows per page</span>
        <HistorySelect label="Rows per page" value={String(pageSize)} options={pageSizes.map((size) => ({ value: String(size), label: `${size} rows` }))} onChange={(value) => onPageSizeChange(Number(value))} />
      </div>
      <div className="flex flex-wrap items-center gap-3">
        <button type="button" disabled={page <= 1} onClick={() => onPageChange(page - 1)} className={button}>Previous</button>
        <span aria-live="polite" aria-atomic="true" className="tabular-nums">Page {page} of {pageCount}</span>
        <button type="button" disabled={page >= pageCount} onClick={() => onPageChange(page + 1)} className={button}>Next</button>
      </div>
    </nav>
  );
}
