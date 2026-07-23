// The @fontsource-variable packages ship CSS with no type declarations, so a
// side-effect import (`import "@fontsource-variable/inter"`) has nothing to
// resolve under moduleResolution: bundler. Declare them so the build type-checks
// from a cold state (the incremental tsc cache had been masking this).
declare module "@fontsource-variable/space-grotesk"
declare module "@fontsource-variable/hanken-grotesk"
declare module "@fontsource-variable/jetbrains-mono"
