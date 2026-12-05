"use client";

import { AgentFilterPopUp, type AgentFilterPopUpProps } from "../AgentFilterPopUp";
import { AgentSearchField, type AgentSearchFieldProps } from "../AgentSearchField";

export type AgentFilterToolbarProps = {
  search: AgentSearchFieldProps;
  role: AgentFilterPopUpProps;
  connection: AgentFilterPopUpProps;
  activity: AgentFilterPopUpProps;
  label?: string;
  appearance?: "light" | "dark";
};

// FigCraft Monitor: AgentFilterToolbar (10657), illustrated at 708px with 240/144/144/144px tracks.
export function AgentFilterToolbar({ search, role, connection, activity, label = "Filter daftar agent", appearance = "light" }: AgentFilterToolbarProps) {
  return (
    <div className="@container/roster-filters w-full min-w-0 max-w-[708px]">
      <div role="group" aria-label={label} className="grid items-center gap-3 @min-[260px]/roster-filters:grid-cols-2 @min-[570px]/roster-filters:grid-cols-[minmax(146px,5fr)_repeat(3,minmax(105px,3fr))]">
        <AgentSearchField appearance={appearance} fill {...search} />
        <AgentFilterPopUp appearance={appearance} fill {...role} />
        <AgentFilterPopUp appearance={appearance} fill {...connection} />
        <AgentFilterPopUp appearance={appearance} fill {...activity} />
      </div>
    </div>
  );
}
