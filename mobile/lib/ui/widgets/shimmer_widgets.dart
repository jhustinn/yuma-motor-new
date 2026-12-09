import 'package:flutter/material.dart';
import 'package:shimmer/shimmer.dart';

/// Shimmer loading skeleton widgets for different content types

class ShimmerLoading extends StatelessWidget {
  final double width;
  final double height;
  final BorderRadius? borderRadius;

  const ShimmerLoading({
    this.width = double.infinity,
    this.height = 16,
    this.borderRadius,
    super.key,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return Shimmer.fromColors(
      baseColor: isDark ? Colors.grey[700]! : Colors.grey[300]!,
      highlightColor: isDark ? Colors.grey[600]! : Colors.grey[100]!,
      child: Container(
        width: width,
        height: height,
        decoration: BoxDecoration(
          color: isDark ? Colors.grey[700] : Colors.grey[300],
          borderRadius: borderRadius ?? BorderRadius.circular(8),
        ),
      ),
    );
  }
}

class ShimmerListLoader extends StatelessWidget {
  final int itemCount;
  final double itemHeight;

  const ShimmerListLoader({
    this.itemCount = 6,
    this.itemHeight = 100,
    super.key,
  });

  @override
  Widget build(BuildContext context) {
    return ListView.builder(
      itemCount: itemCount,
      padding: const EdgeInsets.all(16),
      itemBuilder: (context, index) => Padding(
        padding: const EdgeInsets.only(bottom: 16),
        child: ShimmerCardSkeleton(height: itemHeight),
      ),
    );
  }
}

class ShimmerCardSkeleton extends StatelessWidget {
  final double height;

  const ShimmerCardSkeleton({this.height = 100, super.key});

  @override
  Widget build(BuildContext context) {
    return Container(
      height: height,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(12),
        color: Theme.of(context).cardColor,
      ),
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Row(
            children: [
              ShimmerLoading(width: 50, height: 50, borderRadius: BorderRadius.circular(8)),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    ShimmerLoading(width: double.infinity, height: 16),
                    const SizedBox(height: 8),
                    ShimmerLoading(width: 150, height: 12),
                  ],
                ),
              ),
            ],
          ),
          ShimmerLoading(width: 100, height: 12),
        ],
      ),
    );
  }
}

class ShimmerGridLoader extends StatelessWidget {
  final int itemCount;
  final int crossAxisCount;

  const ShimmerGridLoader({
    this.itemCount = 6,
    this.crossAxisCount = 2,
    super.key,
  });

  @override
  Widget build(BuildContext context) {
    return GridView.builder(
      gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: crossAxisCount,
        crossAxisSpacing: 16,
        mainAxisSpacing: 16,
      ),
      padding: const EdgeInsets.all(16),
      itemCount: itemCount,
      itemBuilder: (context, index) => ShimmerLoading(
        height: 180,
        borderRadius: BorderRadius.circular(12),
      ),
    );
  }
}

class ShimmerTableLoader extends StatelessWidget {
  final int rowCount;
  final int columnCount;

  const ShimmerTableLoader({
    this.rowCount = 5,
    this.columnCount = 3,
    super.key,
  });

  @override
  Widget build(BuildContext context) {
    return ListView.builder(
      itemCount: rowCount,
      padding: const EdgeInsets.all(16),
      itemBuilder: (context, index) => Padding(
        padding: const EdgeInsets.only(bottom: 12),
        child: Row(
          children: List.generate(
            columnCount,
            (colIndex) => Expanded(
              child: Padding(
                padding: const EdgeInsets.only(right: 8),
                child: ShimmerLoading(
                  height: 16,
                  borderRadius: BorderRadius.circular(4),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
