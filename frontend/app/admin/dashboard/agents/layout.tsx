"use client";

import { useRouter, useSelectedLayoutSegment } from "next/navigation";
import { useState, useTransition, type ReactNode } from "react";
import { Toolbar } from "@/components/monitor";
import { Sidebar, type SidebarState } from "@/components/monitor/sidebar";
import styles from "@/components/monitor/Typography.module.css";
import { navigation } from "./navigation";

export default function MonitorLayout({ children }: { children: ReactNode }) {
  const segment = useSelectedLayoutSegment();
  const router = useRouter();
  const [refreshing, startRefresh] = useTransition();
  const current = navigation.find((item) => item.id === segment) ?? navigation[0];
  const [sidebarState, setSidebarState] = useState<SidebarState>("Expanded");

  return (
    <div lang="en" className={`${styles.typography} fixed inset-0 isolate grid w-full grid-cols-[auto_minmax(0,1fr)] grid-rows-[minmax(0,1fr)] overflow-hidden bg-[#fdfdfd] text-[#242426] [color-scheme:light] [&>aside]:relative [&>aside]:z-20`}>
      <Sidebar brandTitle="Monitor" brandSubtitle="Agent" navigation={navigation} activeId={current.id} project="Creative Universe" gatewayState="Online" environment="Local environment" state={sidebarState} onStateChange={setSidebarState} />
      <div className="grid min-h-0 min-w-0 grid-rows-[auto_minmax(0,1fr)]">
        <div className="relative z-10">
          <Toolbar parentLabel="Monitor" currentLabel={current.label}
            connectionLabel="Sample connection status; not live"
            info="This Monitor view uses sample data. Live connection status is not available."
            refreshState={refreshing ? "Refreshing" : "Default"}
            onRefresh={() => startRefresh(() => router.refresh())} />
        </div>
        <main key={current.id} aria-label={`${current.label} content`} tabIndex={0} className="min-h-0 min-w-0 overflow-auto overscroll-contain focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#0059ce]">
          <div className="mx-auto max-w-[1320px] px-[clamp(24px,4.45vw,64px)] pt-6 pb-12">{children}</div>
        </main>
      </div>
    </div>
  );
}
