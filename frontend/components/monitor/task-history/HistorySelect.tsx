import { Icon } from "../Icon";
import { focusRing } from "../focusRing";

export function HistorySelect<T extends string>({ label, value, options, onChange, className = "" }: {
  label: string; value: T; options: readonly { value: T; label: string }[]; onChange: (value: T) => void; className?: string;
}) {
  return (
    <label className={`relative inline-flex min-w-0 ${className}`}>
      <span className="sr-only">{label}</span>
      <select value={value} onChange={(event) => {
        const option = options.find((entry) => entry.value === event.target.value);
        if (option) onChange(option.value);
      }} className={`h-9 w-full min-w-0 cursor-pointer appearance-none truncate rounded-full bg-[#f0f0f2] pr-9 pl-3 text-[13px] font-medium hover:bg-[#e8e8ec] group-data-[appearance=dark]/history:bg-[#38383b] group-data-[appearance=dark]/history:[color-scheme:dark] group-data-[appearance=dark]/history:hover:bg-[#414145] ${focusRing}`}>
        {options.map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}
      </select>
      <Icon name="chevrons" className="pointer-events-none absolute top-1/2 right-3 size-3.5 -translate-y-1/2" />
    </label>
  );
}
