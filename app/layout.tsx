import type { Metadata } from "next";
import "./globals.css";

export const metadata: Metadata = {
  title: "JERRY — Beyond the Game",
  description: "A personal gaming portfolio.",
};

export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return (
    <html lang="en">
      <body>{children}</body>
    </html>
  );
}
