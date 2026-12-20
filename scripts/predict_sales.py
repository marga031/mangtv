import json
import math
import sys


def fit_linear_regression(sales):
    if len(sales) != 12:
        raise ValueError("Exactly 12 monthly sales values are required.")
    if not all(math.isfinite(value) for value in sales):
        raise ValueError("Sales values must be finite numbers.")
    if any(value < 0 for value in sales):
        raise ValueError("Monthly sales values cannot be negative.")

    x_values = range(len(sales))
    count = len(sales)
    sum_x = sum(x_values)
    sum_y = sum(sales)
    sum_xy = sum(x * y for x, y in zip(x_values, sales))
    sum_x_squared = sum(x * x for x in x_values)
    denominator = count * sum_x_squared - sum_x * sum_x

    if denominator == 0:
        raise ValueError("Sales periods must have distinct positions.")

    slope = (count * sum_xy - sum_x * sum_y) / denominator
    intercept = (sum_y - slope * sum_x) / count
    prediction = max(0.0, slope * count + intercept)
    average = sum_y / count
    residual_sum_squares = sum(
        (actual - (slope * x + intercept)) ** 2
        for x, actual in zip(x_values, sales)
    )
    total_sum_squares = sum((actual - average) ** 2 for actual in sales)
    r_squared = (
        1.0
        if total_sum_squares == 0
        else min(1.0, max(0.0, 1.0 - residual_sum_squares / total_sum_squares))
    )

    return {
        "slope": slope,
        "intercept": intercept,
        "prediction": prediction,
        "average": average,
        "r_squared": r_squared,
    }


def main():
    try:
        payload = json.load(sys.stdin)
        if not isinstance(payload, dict) or not isinstance(payload.get("sales"), list):
            raise ValueError('Input must be a JSON object with a "sales" list.')
        sales = payload["sales"]
        if any(isinstance(value, bool) or not isinstance(value, (int, float)) for value in sales):
            raise ValueError("Sales values must be numbers.")
        result = fit_linear_regression(sales)
    except (json.JSONDecodeError, ValueError) as error:
        print(str(error), file=sys.stderr)
        return 2

    print(json.dumps(result, allow_nan=False))
    return 0


if __name__ == "__main__":
    sys.exit(main())
