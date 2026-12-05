import Link from "next/link";
import { focusRing } from "../focusRing";
import { formatTaskDuration, type TaskHistoryTask } from "./model";

const tones = {
  positive: "bg-[#34c759] group-data-[appearance=dark]/history:bg-[#30d158]",
  neutral: "bg-[#8e8e93]",
  warning: "bg-[#d98600] group-data-[appearance=dark]/history:bg-[#ff9f0a]",
  critical: "bg-[#e3332a] group-data-[appearance=dark]/history:bg-[#ff453a]",
};

// FigCraft 12761; a drawer trigger is opt-in; an explicit navigation link takes precedence.
export function TaskHistoryRow(task: TaskHistoryTask & { onSelect?: () => void }) {
  const { id, name, agent, status, statusTone = /^(closed|completed)$/i.test(status) ? "positive" : "neutral", attemptCount, timestamp, dateTime, href, onSelect } = task;
  const cell = "break-words px-2 py-2.5";
  return (
    <tr className="h-[44px] border-t border-[#e6e6ea] bg-white text-[13px] leading-4 group-data-[appearance=dark]/history:border-white/10 group-data-[appearance=dark]/history:bg-[#262628]">
      <td className={`${cell} pl-5 text-black/65 group-data-[appearance=dark]/history:text-white/65`}>{id}</td>
      <th scope="row" className={`${cell} text-left font-semibold`}>
        {href ? <Link href={href} className={`rounded-sm underline underline-offset-2 ${focusRing}`}>{name}</Link> : onSelect ? (
          <button type="button" aria-haspopup="dialog" aria-label={`View details for ${id}: ${name}`} onClick={onSelect}
            className={`max-w-full cursor-pointer rounded-sm text-left wrap-anywhere hover:underline ${focusRing}`}>{name}</button>
        ) : name}
      </th>
      <td className={cell}>{agent}</td>
      <td className={cell}><span className="flex items-center gap-[9px] font-medium text-black/65 group-data-[appearance=dark]/history:text-white/65"><span aria-hidden="true" className={`size-2 shrink-0 rounded-full ${tones[statusTone]}`} />{status}</span></td>
      <td className={`${cell} tabular-nums text-black/65 group-data-[appearance=dark]/history:text-white/65`}>{attemptCount ?? "—"}</td>
      <td className={`${cell} tabular-nums text-black/65 group-data-[appearance=dark]/history:text-white/65`}><time dateTime={dateTime ?? timestamp}>{timestamp}</time></td>
      <td className={`${cell} pr-5 tabular-nums text-black/65 group-data-[appearance=dark]/history:text-white/65`}>{formatTaskDuration(task)}</td>
    </tr>
  );
}
