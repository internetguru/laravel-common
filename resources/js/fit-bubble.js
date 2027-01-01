const MARGIN = 8;

// The bubble of a chip near the edge is moved back into the window
export default (bubble) => {
    bubble.style.removeProperty('--ig-bubble-shift');

    const { left, right } = bubble.getBoundingClientRect();
    const width = document.documentElement.clientWidth;
    const shift = Math.max(MARGIN - left, 0) || Math.min(width - MARGIN - right, 0);

    if (shift !== 0) {
        bubble.style.setProperty('--ig-bubble-shift', `${shift}px`);
    }
};
